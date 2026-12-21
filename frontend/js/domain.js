export const requestStatuses = ['Requested', 'Approved', 'Diagnosing', 'In Progress', 'Ready for Pickup', 'Completed', 'Cancelled'];
export const ticketStatuses = ['Open', 'In Progress', 'Waiting for Customer', 'Resolved', 'Closed'];
export const orderTransitions = {
 'Approved':['Approved','Diagnosing','In Progress','Cancelled'],
 'Diagnosing':['Diagnosing','In Progress','Cancelled'],
 'In Progress':['In Progress','Ready for Pickup','Cancelled'],
 'Ready for Pickup':['Ready for Pickup','In Progress','Completed'],
 'Completed':['Completed'], 'Cancelled':['Cancelled']
};
export const ticketTransitions = {
 'Open':['Open','In Progress','Resolved','Closed'],
 'In Progress':['In Progress','Waiting for Customer','Resolved','Closed'],
 'Waiting for Customer':['Waiting for Customer','In Progress','Resolved','Closed'],
 'Resolved':['Resolved','In Progress','Closed'], 'Closed':['Closed']
};
