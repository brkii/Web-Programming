<?php
declare(strict_types=1);

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class AuthService
{
    private UserDao $users;
    public function __construct(?UserDao $users = null) { $this->users = $users ?? new UserDao(); }

    private function settings(): array
    {
        $path = __DIR__ . '/../config/config.php';
        if (!is_file($path)) { throw new RuntimeException('Local configuration is missing.'); }
        require_once $path;
        $secret = method_exists(Config::class, 'JWT_SECRET') ? Config::JWT_SECRET() : (getenv('JWT_SECRET') ?: '');
        $ttl = method_exists(Config::class, 'JWT_EXPIRATION') ? Config::JWT_EXPIRATION() : 3600;
        if (strlen($secret) < 32 || $ttl < 60 || $ttl > 86400) { throw new RuntimeException('Configure a JWT secret of at least 32 bytes and expiration between 60 and 86400 seconds.'); }
        return [$secret, $ttl];
    }

    public function register(array $data): array
    {
        $this->settings();
        Validator::fields($data, ['full_name', 'email', 'password', 'city']);
        $data['role'] = Roles::CUSTOMER;
        $user = (new UserService($this->users))->create($data);
        Logger::info('REGISTER', ['user' => $user['id'], 'role' => $user['role']]);
        return $this->issue($user);
    }

    public function login(array $data): array
    {
        Validator::fields($data, ['email', 'password']);
        $email = strtolower(Validator::text($data['email'] ?? null, 'email', 190));
        if (!is_string($data['password'] ?? null) || strlen($data['password']) > 72) { throw new ValidationException('Enter a valid password.'); }
        $credentials = $this->users->getCredentialsByEmail($email);
        // A valid dummy hash keeps unknown accounts on the same password verification path.
        $hash = $credentials['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        if (!password_verify($data['password'], $hash) || !$credentials) {
            Logger::error('LOGIN_FAILED');
            throw new UnauthorizedException('Invalid email or password.');
        }
        $user = $this->users->getById($credentials['id']);
        $result = $this->issue($user);
        Logger::info('LOGIN', ['user' => $user['id'], 'role' => $user['role']]);
        return $result;
    }

    private function issue(array $user): array
    {
        [$secret, $ttl] = $this->settings();
        $now = time();
        return ['user' => $user, 'token' => JWT::encode([
            'iss' => 'pitstop-os', 'sub' => (string) $user['id'], 'iat' => $now, 'exp' => $now + $ttl,
            'user' => ['id' => $user['id'], 'role' => $user['role']],
        ], $secret, 'HS256'), 'expires_at' => $now + $ttl];
    }

    public function authenticate(string $token): array
    {
        [$secret] = $this->settings();
        try { $claims = JWT::decode($token, new Key($secret, 'HS256')); }
        catch (ExpiredException $e) { throw new UnauthorizedException('Your session has expired. Please log in again.'); }
        catch (UnexpectedValueException|DomainException $e) { throw new UnauthorizedException('Invalid authentication token.'); }
        if (($claims->iss ?? null) !== 'pitstop-os' || !isset($claims->exp, $claims->iat, $claims->sub)
            || !is_int($claims->exp) || !is_int($claims->iat) || !is_string($claims->sub)
            || !ctype_digit($claims->sub) || (int) $claims->sub < 1 || (int) $claims->sub > 2147483647) {
            throw new UnauthorizedException('Invalid authentication token.');
        }
        // Reload identity so deleted users and changed roles take effect immediately.
        $user = $this->users->getById((int) $claims->sub);
        if (!$user || !in_array($user['role'], Roles::ALL, true)) { throw new UnauthorizedException('This account is no longer available.'); }
        return $user;
    }
}
