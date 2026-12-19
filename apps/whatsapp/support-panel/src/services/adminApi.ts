import { http } from './http';

export const adminApi = {
  listLogistiAiAgents: () => http.get('/api/logisti/ai-agents'),
  listLogistiWorkflows: () => http.get('/api/logisti/workflows'),
  // Companies / Tenants
  listCompanies: () => http.get('/api/admin/companies'),
  createCompany: (payload) => http.post('/api/admin/companies', payload),
  updateCompany: (id, payload) => http.put(`/api/admin/companies/${id}`, payload),
  deleteCompany: (id) => http.delete(`/api/admin/companies/${id}`),

  // Departments
  listDepts: () => http.get('/api/admin/departments'),
  createDept: (data) => http.post('/api/admin/departments', data),
  updateDept: (id, data) => http.put(`/api/admin/departments/${id}`, data),
  deleteDept: (id) => http.delete(`/api/admin/departments/${id}`),

  // Agents
  listAgents: () => http.get('/api/admin/agents'),
  createAgent: (payload) => http.post('/api/admin/agents', payload),
  updateAgent: (id, payload) => {
    if (typeof FormData !== 'undefined' && payload instanceof FormData) {
      payload.append('_method', 'PUT');
      return http.post(`/api/admin/agents/${id}`, payload);
    }
    return http.put(`/api/admin/agents/${id}`, payload);
  },
  deleteAgent: (id) => http.delete(`/api/admin/agents/${id}`),

  // Templates
  listTemplates: () => http.get('/api/admin/templates'),
  createTemplate: (payload) => http.post('/api/admin/templates', payload),
  updateTemplate: (id, payload) => http.put(`/api/admin/templates/${id}`, payload),
  deleteTemplate: (id) => http.delete(`/api/admin/templates/${id}`),
  submitTemplate: (id) => http.post(`/api/admin/templates/${id}/submit`),
  refreshTemplate: (id) => http.post(`/api/admin/templates/${id}/refresh`),
  syncTemplates: () => http.get('/api/admin/sync-templates'),

  // Quick Replies
  listQuickReplies: (department_id) => http.get('/api/admin/quick-replies', {
    params: department_id ? { department_id } : {}
  }),
  createQuickReply: (payload) => http.post('/api/admin/quick-replies', payload),
  updateQuickReply: (id, payload) => http.put(`/api/admin/quick-replies/${id}`, payload),
  deleteQuickReply: (id) => http.delete(`/api/admin/quick-replies/${id}`),

  // AI Bot Settings
  getAiSettings: () => http.get('/api/admin/ai/settings'),
  updateAiSettings: (payload) => http.put('/api/admin/ai/settings', payload),
  testAiReply: (payload) => http.post('/api/admin/ai/test-reply', payload),

  // Call Settings (Aircall)
  getCallSettings: () => http.get('/api/admin/call/settings'),
  updateCallSettings: (payload) => http.put('/api/admin/call/settings', payload),

  // Class Sessions / Schedules
  listClassSessions: (params = {}) => http.get('/api/admin/class-sessions', { params }),
  createClassSession: (payload) => http.post('/api/admin/class-sessions', payload),
  updateClassSession: (id, payload) => http.put(`/api/admin/class-sessions/${id}`, payload),
  deleteClassSession: (id) => http.delete(`/api/admin/class-sessions/${id}`),

  // Catalog
  listCourses: (params = {}) => http.get('/api/admin/catalog/courses', { params }),
  createCourse: (payload) => http.post('/api/admin/catalog/courses', payload),
  updateCourse: (id, payload) => http.put(`/api/admin/catalog/courses/${id}`, payload),
  deleteCourse: (id) => http.delete(`/api/admin/catalog/courses/${id}`),
  listPackages: (params = {}) => http.get('/api/admin/catalog/packages', { params }),
  createPackage: (payload) => http.post('/api/admin/catalog/packages', payload),
  updatePackage: (id, payload) => http.put(`/api/admin/catalog/packages/${id}`, payload),
  deletePackage: (id) => http.delete(`/api/admin/catalog/packages/${id}`),
  listPlans: (params = {}) => http.get('/api/admin/plans', { params }),
  createPlan: (payload) => http.post('/api/admin/plans', payload),
  updatePlan: (id, payload) => http.put(`/api/admin/plans/${id}`, payload),
  deletePlan: (id) => http.delete(`/api/admin/plans/${id}`),

  // Sales
  listSales: () => http.get('/api/admin/sales'),
  createSale: (payload) => http.post('/api/admin/sales', payload),
  updateSale: (id, payload) => http.put(`/api/admin/sales/${id}`, payload),
  deleteSale: (id) => http.delete(`/api/admin/sales/${id}`),

  // Payments
  listPayments: () => http.get('/api/admin/payments'),
  createPayment: (payload) => http.post('/api/admin/payments', payload),
  updatePayment: (id, payload) => http.put(`/api/admin/payments/${id}`, payload),
  deletePayment: (id) => http.delete(`/api/admin/payments/${id}`),

  // Bookings
  listBookings: () => http.get('/api/admin/bookings'),
  createBooking: (payload) => http.post('/api/admin/bookings', payload),
  updateBooking: (id, payload) => http.put(`/api/admin/bookings/${id}`, payload),
  deleteBooking: (id) => http.delete(`/api/admin/bookings/${id}`),

  // Business Reports
  getBusinessSummary: () => http.get('/api/admin/business-reports/summary'),

  // CRM helpers for admin workspaces
  listLeads: (params = {}) => http.get('/api/leads', { params }),

  // Analytics
  getAgentAnalytics: async () => {
    try {
      const response = await http.get('/api/agent-analytics');
      return response.data;
    } catch (error) {
      throw error;
    }
  },
  getAssignmentMessages: async () => {
    try {
      const response = await http.get('/api/messages/assignment');
      return response.data;
    } catch (error) {
      throw error;
    }
  },
  getTransferMessages: async () => {
    try {
      const response = await http.get('/api/messages/transfer');
      return response.data;
    } catch (error) {
      throw error;
    }
  },
  getReplyTimeouts: async () => {
    try {
      const response = await http.get('/api/messages/reply-timed-out');
      return response.data;
    } catch (error) {
      throw error;
    }
  },
  getNewContacts: (start_date, end_date) => http.get('/api/contacts/new/today', { params: { start_date, end_date } }),
};
