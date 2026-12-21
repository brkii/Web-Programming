<?php
use OpenApi\Attributes as OA;
class AuthPaths {
    #[OA\Post(path: '/auth/login', tags: ['auth'], security: [], summary: 'Login',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['email', 'password'], properties: [new OA\Property(property: 'email', type: 'string'), new OA\Property(property: 'password', type: 'string', format: 'password')])),
        responses: [new OA\Response(response: 200, description: 'User, token and expires_at', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'user', ref: '#/components/schemas/User'), new OA\Property(property: 'token', type: 'string'), new OA\Property(property: 'expires_at', type: 'integer')])),
        new OA\Response(response: 400, description: 'Invalid input'), new OA\Response(response: 401, description: 'Invalid credentials'), new OA\Response(response: 500, description: 'Server error')])]
    public function login(): void {}
    #[OA\Post(path: '/auth/register', tags: ['auth'], security: [], summary: 'Register',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['email', 'password', 'full_name', 'city'], properties: [new OA\Property(property: 'email', type: 'string'), new OA\Property(property: 'password', type: 'string', format: 'password'), new OA\Property(property: 'full_name', type: 'string'), new OA\Property(property: 'city', type: 'string')])),
        responses: [new OA\Response(response: 201, description: 'User, token and expires_at', content: new OA\JsonContent(type: 'object', properties: [new OA\Property(property: 'user', ref: '#/components/schemas/User'), new OA\Property(property: 'token', type: 'string'), new OA\Property(property: 'expires_at', type: 'integer')])),
        new OA\Response(response: 400, description: 'Invalid input'), new OA\Response(response: 401, description: 'Invalid credentials'), new OA\Response(response: 500, description: 'Server error')])]
    public function register(): void {}
    #[OA\Get(path: '/auth/me', tags: ['auth'], responses: [new OA\Response(response: 200, description: 'Current user', content: new OA\JsonContent(ref: '#/components/schemas/User')), new OA\Response(response: 401, description: 'Invalid session')])]
    public function me(): void {}
    #[OA\Get(path: '/people', tags: ['users'], summary: 'Names for visible relationships (no email or city)', responses: [new OA\Response(response: 200, description: 'Names', content: new OA\JsonContent(type: 'array', items: new OA\Items(type: 'object', properties: [new OA\Property(property: 'id', type: 'integer'), new OA\Property(property: 'full_name', type: 'string'), new OA\Property(property: 'role', type: 'string')]))), new OA\Response(response: 401, description: 'Invalid session')])]
    public function people(): void {}
}
