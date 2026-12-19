
// src/http.js prod
import axios from 'axios';

const rawBase = (import.meta.env.VITE_API_BASE || '').trim();
const normalizedBaseURL =
  rawBase === '' || rawBase === '/' ? '' : rawBase.replace(/\/+$/, '');

export const http = axios.create({
  // If VITE_API_BASE is unset, use same-origin (works in prod under /panel)
  baseURL: normalizedBaseURL,
  withCredentials: true,
  // Axios does not attach the XSRF header for cross-origin requests unless
  // this is explicitly enabled. The panel (3010) calls the API (8010).
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
});

// Sanctum/XSRF
http.defaults.xsrfCookieName = 'XSRF-TOKEN';
http.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';

export async function ensureCsrf() {
  try { await http.get('/sanctum/csrf-cookie'); } catch {}
}

// simple retry on 419/401 to refresh CSRF
http.interceptors.response.use(
  r => r,
  async (err) => {
    const { config, response } = err || {};
    const url = config?.url || '';

    // Skip retry for /api/me to avoid double-calling while unauthenticated
    if (url?.includes('/api/me') || url?.includes('/sanctum/csrf-cookie')) {
      return Promise.reject(err);
    }

    if (response?.status === 419 && config && !config._csrfRetried) {
      config._csrfRetried = true;
      await ensureCsrf();
      return http(config);
    }
    return Promise.reject(err);
  }
);

// helpers
export const apiLogin  = (e,p,r=true)=>ensureCsrf().then(()=>http.post('/login',{email:e,password:p,remember:r}));
export const apiLogout = ()=>http.post('/logout');
export const apiMe     = async () => {
  const {data} = await http.get('/api/me');
  return data;
}
export const apiBootstrap = async () => {
  const { data } = await http.get('/api/bootstrap');
  return data;
}

// your API group
export const api = {
  getLogistiContact: async (phone) => {
    const response = await http.get('/api/logisti/contact', { params: { phone } });
    return response.data;
  },
  updateMe: async (payload) => {
    const response = await http.patch('/api/me', payload);
    return response.data;
  },
  uploadMeAvatar: async (formData) => {
    const response = await http.post('/api/me/avatar', formData);
    return response.data;
  },
  assignConversation: async (conversationId, { user_id, department_id, notes }) => {
    try {
      const response = await http.post(`/api/conversations/${conversationId}/assign`, {
        user_id,
        department_id,
        notes
      });
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  // Auth
  apiLogin: (e, p, r = true) => ensureCsrf().then(() => http.post('/login', { email: e, password: p, remember: r })),
  apiLogout: () => http.post('/logout'),
  apiMe: async () => {
    const {data} = await http.get('/api/me');
    return data;
  },
  apiBootstrap: async () => {
    const { data } = await http.get('/api/bootstrap');
    return data;
  },
  // Conversations
  listConversations: (pageParam = '') => pageParam ? http.get(`/api/conversations?status=all&page=${pageParam}`) : http.get('/api/conversations?status=all&page=1&per_page=20'),
  getMessages: (id) => http.get(`/api/conversations/${id}/messages`),
  // Messaging
  sendText: async (payload) => {
    return await http.post('/api/wa/send-text', payload);
  },
  sendTemplate: (payload) => http.post('/api/wa/send-template', payload),
  sendMedia: async (formData) => {
    // Do NOT force multipart Content-Type; browser must set boundary automatically.
    return await http.post('/api/wa/send-media', formData);
  },
  sendNote: (payload) => http.post('/api/wa/send-note', payload),
  getCallRuntimeConfig: async () => {
    const response = await http.get('/api/call/runtime-config');
    return response.data;
  },
  // Conversation actions
  markConversationRead: (id) => http.post(`/api/conversations/${id}/read`),
  markConversationUnread: (id, read = false) => http.post(`/api/conversations/${id}/unread`, { read }),
  resolveConversation: (id, payload) => http.post(`/api/conversations/${id}/resolve`, payload),
  transferConversation: (id, payload) => http.post(`/api/conversations/${id}/transfer`, payload),
  pinConversation: async (conversationId, duration) => {
    try {
      const response = await http.post(`/api/conversations/${conversationId}/pin`, {
        duration: duration
      });
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  unpinConversation: async (conversationId) => {
    try {
      const response = await http.post(`/api/conversations/${conversationId}/unpin`);
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  // Templates
  listTemplates: async () => {
    try {
      const response = await http.get('/api/templates');
      if (Array.isArray(response.data)) {
        return response.data;
      } else if (response.data?.data && Array.isArray(response.data.data)) {
        return response.data.data;
      } else {
        return [];
      }
    } catch (error) {
      
      throw error;
    }
  },
  // Contacts
  upsertContact: async (contact) => {
    try {
      const response = await http.post('/api/contacts', contact);
      return response.data;
    } catch (error) {
      if (error?.response?.status === 404) {
        
        return {
          id: Date.now(),
          name: contact.name,
          phone: contact.phone,
          created_at: new Date().toISOString(),
          updated_at: new Date().toISOString()
        };
      }
      throw error;
    }
  },
  updateContact: async (contactId, contactData) => {
    try {
      const response = await http.patch(`/api/contacts/${contactId}`, contactData);
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  // Customers
  searchCustomers: async (query) => {
    try {
      const response = await http.get(`/api/customers/search?q=${encodeURIComponent(query)}`);
      return Array.isArray(response.data) ? response.data : 
             Array.isArray(response.data?.data) ? response.data.data : [];
    } catch (error) {
      if (error?.response?.status === 404) {
        
        return [];
      }
      throw error;
    }
  },
  getCustomerByPhone: async (phone) => {
    try {
      const response = await http.get(`/api/customers/${encodeURIComponent(phone)}`);
      return response.data;
    } catch (error) {
      if (error?.response?.status === 404) {
        
        return null;
      }
      throw error;
    }
  },
  listContacts: async () => {
    try {
      const allContacts = [];
      let currentPage = 1;
      let hasMorePages = true;

      while (hasMorePages) {
        const response = await http.get(`/api/contacts?page=${currentPage}`);

        // Handle paginated response
        const pageData = Array.isArray(response.data) ? response.data :
                        Array.isArray(response.data?.data) ? response.data.data : [];

        allContacts.push(...pageData);

        // Check if there are more pages
        const pagination = response.data;
        if (pagination && typeof pagination === 'object' && 'last_page' in pagination) {
          hasMorePages = currentPage < pagination.last_page;
          currentPage++;
        } else {
          // If no pagination info, assume single page
          hasMorePages = false;
        }
      }

      return allContacts;
    } catch (error) {
      if (error?.response?.status === 404) {

        return [];
      }
      throw error;
    }
  },
  // Team
  listTeam: async (departmentId = null) => {
    try {
      const params = departmentId ? { department_id: departmentId } : {};
      const response = await http.get('/api/team', { params });
      return Array.isArray(response.data) ? response.data :
             Array.isArray(response.data?.data) ? response.data.data : [];
    } catch (error) {
      
      throw error;
    }
  },
  // All Agents (for transfer dialog - bypass department filtering)
  listAllAgents: async () => {
    try {
      // Try /api/all-agents first (since it returns all agents without filtering)
      const response = await http.get('/api/all-agents');

      // Handle the response structure: { success: true, data: [...] }
      const agentsData = response.data?.data || response.data;

      if (Array.isArray(agentsData)) {
        return agentsData;
      }

      
      return [];
    } catch (error) {
      
      try {
        // Fallback to /api/agents endpoint
        const response = await http.get('/api/agents');

        // Handle different response structures
        const agentsData = response.data?.data || response.data;

        if (Array.isArray(agentsData)) {
          return agentsData;
        }

        
        return [];
      } catch (agentsError) {
        
        try {
          // Final fallback to team endpoint
          const response = await http.get('/api/team');
          const agentsData = Array.isArray(response.data) ? response.data :
                            Array.isArray(response.data?.data) ? response.data.data : [];
          return agentsData;
        } catch (teamError) {
          
          throw teamError;
        }
      }
    }
  },
  // Departments
  listDepartments: async () => {
    try {
      const response = await http.get('/api/departments');
      return Array.isArray(response.data) ? response.data :
              Array.isArray(response.data?.data) ? response.data.data : [];
    } catch (error) {
      
      throw error;
    }
  },
  // Tags
  listTags: async () => {
    try {
      const response = await http.get('/api/tags');
      return Array.isArray(response.data) ? response.data :
              Array.isArray(response.data?.data) ? response.data.data : [];
    } catch (error) {
      
      throw error;
    }
  },
  attachTags: async (conversationId, tags) => {
    try {
      const response = await http.post(`/api/conversations/${conversationId}/tags`, { tags });
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  addReaction: async (conversationId, message_wamid, emoji) => {
    try {
      const response = await http.post('/api/wa/react', {
        conversation_id: conversationId,
        message_wamid,
        emoji
      });
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  pinMessage: async (messageId, payload) => {
    try {
      const response = await http.post(`/api/messages/${messageId}/pin`, payload);
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
  unpinMessage: async (messageId) => {
    try {
      const response = await http.post(`/api/messages/${messageId}/unpin`);
      return response.data;
    } catch (error) {

      throw error;
    }
  },
  putOnHold: async (conversationId, reason, details) => {
    try {
      const payload = { reason };
      if (details) payload.details = details;
      const response = await http.post(`/api/conversations/${conversationId}/onhold`, payload);
      return response.data;
    } catch (error) {

      throw error;
    }
  },
  removeFromHold: async (conversationId, reason, details) => {
    try {
      const payload = { reason };
      if (details) payload.details = details;
      const response = await http.post(`/api/conversations/${conversationId}/onhold`, payload);
      return response.data;
    } catch (error) {

      throw error;
    }
  },
  // Agent Status
  changeAgentStatus: async (agentStatuses) => {
    try {
      
      const response = await http.post('/api/change-agent-status', agentStatuses);
      
      return response.data;
    } catch (error) {
      
      throw error;
    }
  },
   getContactMessages: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/messages`);
       return response.data;
     } catch (error) {
       
       throw error;
     }
   },
   getContactMedia: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/media`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {

         return [];
       }
       throw error;
     }
   },
   getContactVehicles: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/vehicles`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   getContactShipments: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/shipments`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   getSystemMessages: async (conversationId) => {
     try {
       const response = await http.get(`/api/messages/${conversationId}/system-messages`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {

         return { data: [] };
       }
       throw error;
     }
   },
   getContactNotes: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/notes`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   addContactNote: async (contactId, note) => {
     try {
       const response = await http.post(`/api/contacts/${contactId}/notes`, { note });
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   updateContactNote: async (contactId, noteId, note) => {
     try {
       const response = await http.patch(`/api/contacts/${contactId}/notes/${noteId}`, { note });
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   deleteContactNote: async (contactId, noteId) => {
     try {
       const response = await http.delete(`/api/contacts/${contactId}/notes/${noteId}`);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   getContactOptIns: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/opt-ins`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   setContactOptIn: async (contactId, payload) => {
     try {
       const response = await http.post(`/api/contacts/${contactId}/opt-ins`, payload);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   // CRM Leads/Activities/Timeline
   listLeads: async (params = {}) => {
     try {
       const response = await http.get('/api/leads', { params });
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   createLead: async (payload) => {
     try {
       const response = await http.post('/api/leads', payload);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   moveLeadStage: async (leadId, payload) => {
     try {
       const response = await http.post(`/api/leads/${leadId}/move-stage`, payload);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   listPipeline: async () => {
     try {
       const response = await http.get('/api/pipeline');
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   listActivities: async (params = {}) => {
     try {
       const response = await http.get('/api/activities', { params });
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   createActivity: async (payload) => {
     try {
       const response = await http.post('/api/activities', payload);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   completeActivity: async (activityId) => {
     try {
       const response = await http.post(`/api/activities/${activityId}/complete`);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   getContactTimeline: async (contactId) => {
     try {
       const response = await http.get(`/api/crm/contacts/${contactId}/timeline`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         const fallback = await http.get(`/api/contacts/${contactId}/timeline`);
         return fallback.data;
       }
       if (error?.response?.status === 403) {
         return { data: [] };
       }
       throw error;
     }
   },
   getCrmContactOverview: async (contactId) => {
     try {
       const response = await http.get(`/api/crm/contacts/${contactId}/overview`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404 || error?.response?.status === 403) {
         return null;
       }
       throw error;
     }
   },
   getContactAcademyOptions: async (contactId) => {
     try {
       const response = await http.get(`/api/contacts/${contactId}/academy/options`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404 || error?.response?.status === 403) {
         return { data: { courses: [], packages: [], plans: [], sessions: [], sales: [] } };
       }
       throw error;
     }
   },
   listContactStudents: async (contactId) => {
     const response = await http.get(`/api/contacts/${contactId}/students`);
     return response.data;
   },
   createContactStudent: async (contactId, payload) => {
     const response = await http.post(`/api/contacts/${contactId}/students`, payload);
     return response.data;
   },
   updateContactStudent: async (contactId, studentId, payload) => {
     const response = await http.patch(`/api/contacts/${contactId}/students/${studentId}`, payload);
     return response.data;
   },
   createContactAcademyBooking: async (contactId, payload) => {
     const response = await http.post(`/api/contacts/${contactId}/academy/bookings`, payload);
     return response.data;
   },
   updateContactAcademyBooking: async (contactId, bookingId, payload) => {
     const response = await http.patch(`/api/contacts/${contactId}/academy/bookings/${bookingId}`, payload);
     return response.data;
   },
   createContactAcademyPayment: async (contactId, payload) => {
     const response = await http.post(`/api/contacts/${contactId}/academy/payments`, payload);
     return response.data;
   },
   updateContactAcademyPayment: async (contactId, paymentId, payload) => {
     const response = await http.patch(`/api/contacts/${contactId}/academy/payments/${paymentId}`, payload);
     return response.data;
   },
   getCrmContactOrders: async (contactId, params = {}) => {
     try {
       const response = await http.get(`/api/crm/contacts/${contactId}/orders`, { params });
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404 || error?.response?.status === 403) {
         return { data: [], meta: { total: 0 } };
       }
       throw error;
     }
   },
   linkConversationLead: async (conversationId) => {
     try {
       const response = await http.post(`/api/crm/conversations/${conversationId}/link-lead`);
       return response.data;
     } catch (error) {
       if (error?.response?.status === 404) {
         return { data: [] };
       }
       throw error;
     }
   },
   // Notifications
   pollNotifications: async (viewedConversationIds = []) => {
     try {
       const response = await http.post('/api/notify', {
         mark_as_read: viewedConversationIds
       });
       return response.data;
     } catch (error) {
       throw error;
     }
   },
   // Internal Notes
   getInternalNotes: async (conversationId) => {
     try {
       const response = await http.get(`/api/conversations/${conversationId}/internal-notes`);
       return response.data;
     } catch (error) {
       throw error;
     }
   },
 };


