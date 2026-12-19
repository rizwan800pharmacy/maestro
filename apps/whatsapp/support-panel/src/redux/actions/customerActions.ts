import { Dispatch } from 'redux';
import * as constants from '../constants/customerConstants';
import { api } from '@/services/http';
import type {
  CustomerProfile,
  CustomerNote,
  CustomerOrder,
  CustomerInteraction,
  CustomerMedia,
  SystemMessage,
  InternalNote
} from '../types';

export type UpsertContactInput = { 
  contact_id?: string; 
  phone?: string; 
  name?: string; 
  email?: string; 
  avatar_url?: string; 
};
export const upsertContact = (input: UpsertContactInput, conversationId?: number) => {
  return async (dispatch: Dispatch) => {
    try {


      const contact = await api.upsertContact({
        phone: input.phone || '',
        name: input.name || ''
      });

      // Add new contact to Redux store
      dispatch(addContactSuccess(contact));

      // Patch conversation if we know which one is open
      if (conversationId) {
        dispatch({
          type: 'UPDATE_CONVERSATION_SUCCESS',
          payload: {
            id: conversationId,
            customerName: contact?.name || input.name || input.phone || 'Customer',
            phone: contact?.phone || input.phone,
          },
        });
      }


      return contact;
    } catch (error) {

      throw error;
    }
  };
};
// Customer Profile Actions
export const fetchCustomerRequest = () => ({
  type: constants.FETCH_CUSTOMER_REQUEST,
});

export const fetchCustomerSuccess = (customer: CustomerProfile) => ({
  type: constants.FETCH_CUSTOMER_SUCCESS,
  payload: customer,
});

export const fetchCustomerFail = (error: string) => ({
  type: constants.FETCH_CUSTOMER_FAIL,
  payload: error,
});

export const fetchCustomer = (phone: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchCustomerRequest());

    try {
      // Call real API
      const apiResponse = await api.getCustomerByPhone(phone);

      if (!apiResponse || !Array.isArray(apiResponse) || apiResponse.length === 0) {
        throw new Error('Customer not found');
      }

      // API returns an array, get the first item
      const customerData = apiResponse[0];

      // Parse addresses and orders - handle both string and object formats
      let addresses = [];
      let orders = [];


      try {
        if (typeof customerData.addresses === 'string') {
          // The API returns a string that looks like JSON objects separated by commas
          // We need to wrap it in brackets to make it a valid JSON array
          let addressesString = customerData.addresses.trim();

          // Remove control characters (tabs, newlines, etc.) that break JSON parsing
          addressesString = addressesString.replace(/[\x00-\x1F\x7F]/g, '');

          // If it doesn't start with [, add it
          if (!addressesString.startsWith('[')) {
            addressesString = '[' + addressesString + ']';
          }

          // Replace any trailing commas before closing bracket
          addressesString = addressesString.replace(/,(\s*}?\s*)$/, '$1');

          addresses = JSON.parse(addressesString);
        } else if (Array.isArray(customerData.addresses)) {
          addresses = customerData.addresses;
        } else if (customerData.addresses && typeof customerData.addresses === 'object') {
          // If it's an object but not an array, wrap it in an array
          addresses = [customerData.addresses];
        }
      } catch (e) {
        
        addresses = [];
      }

      try {
        if (typeof customerData.orders === 'string') {
          // The API returns a string that looks like JSON objects separated by commas
          // We need to wrap it in brackets to make it a valid JSON array
          let ordersString = customerData.orders.trim();

          // Remove control characters (tabs, newlines, etc.) that break JSON parsing
          ordersString = ordersString.replace(/[\x00-\x1F\x7F]/g, '');

          // If it doesn't start with [, add it
          if (!ordersString.startsWith('[')) {
            ordersString = '[' + ordersString + ']';
          }

          // Replace any trailing commas before closing bracket
          ordersString = ordersString.replace(/,(\s*}?\s*)$/, '$1');

          orders = JSON.parse(ordersString);
        } else if (Array.isArray(customerData.orders)) {
          orders = customerData.orders;
        } else if (customerData.orders && typeof customerData.orders === 'object') {
          // If it's an object but not an array, wrap it in an array
          orders = [customerData.orders];
        }
      } catch (e) {
        
        orders = [];
      }


      // Transform API response to CustomerProfile
      const fullName = `${customerData.firstname || ''} ${customerData.lastname || ''}`.trim();
      const customer: CustomerProfile = {
        id: phone,
        customer_id: customerData.customer_id,
        name: fullName || 'Customer',
        firstname: customerData.firstname,
        lastname: customerData.lastname,
        phone: customerData.telephone,
        registered_date: customerData.registered_date,
        addresses: addresses,
        orders: orders,
        // Order summary fields from API
        order_completed_count: customerData.order_completed_count,
        order_completed_total: customerData.order_completed_total,
        order_count: customerData.order_count,
        order_total: customerData.order_total,
        // Keep existing fields for backward compatibility
        email: customerData.email,
        address: addresses.length > 0 ? addresses[0].address : undefined,
        city: 'Dubai', // Default
        country: 'UAE', // Default
        createdAt: new Date(customerData.registered_date),
        updatedAt: new Date(),
      };

      dispatch(fetchCustomerSuccess(customer));
    } catch (error) {
      dispatch(fetchCustomerFail(
        error instanceof Error ? error.message : 'Failed to fetch customer'
      ));
    }
  };
};

export const updateCustomerRequest = () => ({
  type: constants.UPDATE_CUSTOMER_REQUEST,
});

export const updateCustomerSuccess = (customer: CustomerProfile) => ({
  type: constants.UPDATE_CUSTOMER_SUCCESS,
  payload: customer,
});

export const updateCustomerFail = (error: string) => ({
  type: constants.UPDATE_CUSTOMER_FAIL,
  payload: error,
});

export const updateCustomer = (customerId: string, updates: Partial<CustomerProfile>) => {
  return async (dispatch: Dispatch) => {
    dispatch(updateCustomerRequest());
    
    try {
      // Mock API call - replace with real API
      const updatedCustomer: CustomerProfile = {
        ...updates as CustomerProfile,
        id: customerId,
        updatedAt: new Date(),
      };
      
      dispatch(updateCustomerSuccess(updatedCustomer));
    } catch (error) {
      dispatch(updateCustomerFail(
        error instanceof Error ? error.message : 'Failed to update customer'
      ));
    }
  };
};

export const createCustomerRequest = () => ({
  type: constants.CREATE_CUSTOMER_REQUEST,
});

export const createCustomerSuccess = (customer: CustomerProfile) => ({
  type: constants.CREATE_CUSTOMER_SUCCESS,
  payload: customer,
});

export const createCustomerFail = (error: string) => ({
  type: constants.CREATE_CUSTOMER_FAIL,
  payload: error,
});

export const createCustomer = (customerData: Omit<CustomerProfile, 'id' | 'createdAt' | 'updatedAt'>) => {
  return async (dispatch: Dispatch) => {
    dispatch(createCustomerRequest());
    
    try {
      // Mock API call - replace with real API
      const newCustomer: CustomerProfile = {
        ...customerData,
        id: Date.now().toString(),
        createdAt: new Date(),
        updatedAt: new Date(),
      };
      
      dispatch(createCustomerSuccess(newCustomer));
    } catch (error) {
      dispatch(createCustomerFail(
        error instanceof Error ? error.message : 'Failed to create customer'
      ));
    }
  };
};

// Customer Search Actions
export const searchCustomersRequest = () => ({
  type: constants.SEARCH_CUSTOMERS_REQUEST,
});

export const searchCustomersSuccess = (customers: CustomerProfile[], query: string) => ({
  type: constants.SEARCH_CUSTOMERS_SUCCESS,
  payload: { customers, query },
});

export const searchCustomersFail = (error: string) => ({
  type: constants.SEARCH_CUSTOMERS_FAIL,
  payload: error,
});

export const clearCustomerSearch = () => ({
  type: constants.CLEAR_CUSTOMER_SEARCH,
});

export const searchCustomers = (query: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(searchCustomersRequest());
    
    try {
      // Mock API call - replace with real API
      const customers: CustomerProfile[] = [
        {
          id: '1',
          name: 'Ahmed Al Mansoori',
          phone: '+971 50 123 4567',
          email: 'ahmed.almansoori@email.com',
          createdAt: new Date('2023-01-15'),
          updatedAt: new Date(),
        },
        {
          id: '2',
          name: 'Fatima Hassan',
          phone: '+971 55 234 5678',
          email: 'fatima.hassan@email.com',
          createdAt: new Date('2023-02-20'),
          updatedAt: new Date(),
        }
      ].filter(customer => 
        customer.name.toLowerCase().includes(query.toLowerCase()) ||
        customer.phone.includes(query) ||
        (customer.email && customer.email.toLowerCase().includes(query.toLowerCase()))
      );
      
      dispatch(searchCustomersSuccess(customers, query));
    } catch (error) {
      dispatch(searchCustomersFail(
        error instanceof Error ? error.message : 'Failed to search customers'
      ));
    }
  };
};

// Customer Orders Actions
export const fetchCustomerOrdersRequest = () => ({
  type: constants.FETCH_CUSTOMER_ORDERS_REQUEST,
});

export const fetchCustomerOrdersSuccess = (orders: CustomerOrder[]) => ({
  type: constants.FETCH_CUSTOMER_ORDERS_SUCCESS,
  payload: orders,
});

export const fetchCustomerOrdersFail = (error: string) => ({
  type: constants.FETCH_CUSTOMER_ORDERS_FAIL,
  payload: error,
});

export const fetchCustomerOrders = (customerId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchCustomerOrdersRequest());
    
    try {
      // Mock API call - replace with real API
      const orders: CustomerOrder[] = [
        {
          id: '8001234',
          orderNumber: '#8001234',
          date: new Date('2024-08-15'),
          status: 'delivered',
          total: 245.50,
          items: [
            { name: 'Insulin Novolog', quantity: 2, price: 125.00 },
            { name: 'Blood Glucose Test Strips', quantity: 1, price: 45.50 },
            { name: 'Metformin 500mg', quantity: 1, price: 75.00 }
          ],
          deliveryAddress: 'Sheikh Zayed Road, Dubai'
        },
        {
          id: '8001189',
          orderNumber: '#8001189',
          date: new Date('2024-08-01'),
          status: 'delivered',
          total: 180.00,
          items: [
            { name: 'Lisinopril 10mg', quantity: 1, price: 65.00 },
            { name: 'Amlodipine 5mg', quantity: 1, price: 55.00 },
            { name: 'Aspirin 81mg', quantity: 1, price: 60.00 }
          ],
          deliveryAddress: 'Sheikh Zayed Road, Dubai'
        }
      ];
      
      dispatch(fetchCustomerOrdersSuccess(orders));
    } catch (error) {
      dispatch(fetchCustomerOrdersFail(
        error instanceof Error ? error.message : 'Failed to fetch customer orders'
      ));
    }
  };
};

// Customer Interactions Actions
export const fetchCustomerInteractionsRequest = () => ({
  type: constants.FETCH_CUSTOMER_INTERACTIONS_REQUEST,
});

export const fetchCustomerInteractionsSuccess = (interactions: CustomerInteraction[]) => ({
  type: constants.FETCH_CUSTOMER_INTERACTIONS_SUCCESS,
  payload: interactions,
});

export const fetchCustomerInteractionsFail = (error: string) => ({
  type: constants.FETCH_CUSTOMER_INTERACTIONS_FAIL,
  payload: error,
});

export const fetchCustomerInteractions = (customerId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchCustomerInteractionsRequest());

    try {
      // Remove mock data - will be handled by system messages
      const interactions: CustomerInteraction[] = [];

      dispatch(fetchCustomerInteractionsSuccess(interactions));
    } catch (error) {
      dispatch(fetchCustomerInteractionsFail(
        error instanceof Error ? error.message : 'Failed to fetch customer interactions'
      ));
    }
  };
};

// Customer Notes Actions
export const fetchCustomerNotesRequest = () => ({
  type: constants.FETCH_CUSTOMER_NOTES_REQUEST,
});

export const fetchCustomerNotesSuccess = (notes: CustomerNote[]) => ({
  type: constants.FETCH_CUSTOMER_NOTES_SUCCESS,
  payload: notes,
});

export const fetchCustomerNotesFail = (error: string) => ({
  type: constants.FETCH_CUSTOMER_NOTES_FAIL,
  payload: error,
});

export const fetchCustomerNotes = (customerId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchCustomerNotesRequest());

    try {
      // Call real API
      const apiResponse = await api.getContactNotes(customerId);

      // API returns { success: true, data: [...] }
      const notesData = apiResponse?.data || apiResponse || [];

      // Transform API response to CustomerNote format
      const notes: CustomerNote[] = Array.isArray(notesData) ? notesData.map(item => ({
        id: item.id?.toString() || Date.now().toString(),
        content: item.note || item.content || '',
        createdBy: item.agent?.name || item.created_by || item.createdBy || 'Agent',
        createdAt: item.created_at ? new Date(item.created_at) :
                   item.createdAt ? new Date(item.createdAt) : new Date(),
        type: item.type || 'general'
      })) : [];

      dispatch(fetchCustomerNotesSuccess(notes));
    } catch (error) {
      dispatch(fetchCustomerNotesFail(
        error instanceof Error ? error.message : 'Failed to fetch customer notes'
      ));
    }
  };
};

export const addCustomerNoteRequest = () => ({
  type: constants.ADD_CUSTOMER_NOTE_REQUEST,
});

export const addCustomerNoteSuccess = (note: CustomerNote) => ({
  type: constants.ADD_CUSTOMER_NOTE_SUCCESS,
  payload: note,
});

export const addCustomerNoteFail = (error: string) => ({
  type: constants.ADD_CUSTOMER_NOTE_FAIL,
  payload: error,
});

export const updateCustomerNoteRequest = () => ({
  type: constants.UPDATE_CUSTOMER_NOTE_REQUEST,
});

export const updateCustomerNoteSuccess = (note: CustomerNote) => ({
  type: constants.UPDATE_CUSTOMER_NOTE_SUCCESS,
  payload: note,
});

export const updateCustomerNoteFail = (error: string) => ({
  type: constants.UPDATE_CUSTOMER_NOTE_FAIL,
  payload: error,
});

export const deleteCustomerNoteRequest = () => ({
  type: constants.DELETE_CUSTOMER_NOTE_REQUEST,
});

export const deleteCustomerNoteSuccess = (noteId: string) => ({
  type: constants.DELETE_CUSTOMER_NOTE_SUCCESS,
  payload: noteId,
});

export const deleteCustomerNoteFail = (error: string) => ({
  type: constants.DELETE_CUSTOMER_NOTE_FAIL,
  payload: error,
});

export const addCustomerNote = (customerId: string, content: string, type: CustomerNote['type'], createdBy: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(addCustomerNoteRequest());

    try {
      // Call real API
      const apiResponse = await api.addContactNote(customerId, content);

      // Immediately refetch notes to get the proper agent name from API
      await dispatch<any>(fetchCustomerNotes(customerId));
    } catch (error) {
      dispatch(addCustomerNoteFail(
        error instanceof Error ? error.message : 'Failed to add customer note'
      ));
    }
  };
};

export const updateCustomerNote = (customerId: string, noteId: string, content: string, type: CustomerNote['type']) => {
  return async (dispatch: Dispatch) => {
    dispatch(updateCustomerNoteRequest());

    try {
      // Call real API
      await api.updateContactNote(customerId, noteId, content);

      // Immediately refetch notes to get updated data from API
      await dispatch<any>(fetchCustomerNotes(customerId));
    } catch (error) {
      dispatch(updateCustomerNoteFail(
        error instanceof Error ? error.message : 'Failed to update customer note'
      ));
    }
  };
};

export const deleteCustomerNote = (customerId: string, noteId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(deleteCustomerNoteRequest());

    try {
      // Call real API
      await api.deleteContactNote(customerId, noteId);

      dispatch(deleteCustomerNoteSuccess(noteId));

      // Immediately refetch notes to get updated data from API
      dispatch<any>(fetchCustomerNotes(customerId));
    } catch (error) {
      dispatch(deleteCustomerNoteFail(
        error instanceof Error ? error.message : 'Failed to delete customer note'
      ));
    }
  };
};

// Customer Media Actions
export const fetchCustomerMediaRequest = () => ({
  type: constants.FETCH_CUSTOMER_MEDIA_REQUEST,
});

export const fetchCustomerMediaSuccess = (media: CustomerMedia[]) => ({
  type: constants.FETCH_CUSTOMER_MEDIA_SUCCESS,
  payload: media,
});

export const fetchCustomerMediaFail = (error: string) => ({
  type: constants.FETCH_CUSTOMER_MEDIA_FAIL,
  payload: error,
});

export const fetchCustomerMedia = (customerId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchCustomerMediaRequest());

    try {
      // Call real API
      const apiResponse = await api.getContactMedia(customerId);

      // API returns { success: true, data: [...] }
      const mediaData = apiResponse?.data || apiResponse || [];

      // Transform API response to CustomerMedia format
      const media: CustomerMedia[] = Array.isArray(mediaData) ? mediaData.map(item => {
        // Extract filename from storage_path
        const filename = item.storage_path ? item.storage_path.split('/').pop() : `media_${item.id}.jpg`;

        // Construct URL from storage path - unescape slashes and use full URL
        const cleanPath = item.storage_path ? item.storage_path.replace(/\\/g, '/') : '';
        const url = cleanPath ? `${window.location.origin}/storage/${cleanPath}` : '';

        return {
          id: item.id?.toString() || Date.now().toString(),
          type: item.kind === 'image' ? 'image' :
                item.kind === 'document' ? 'document' :
                item.kind === 'video' ? 'video' : 'document',
          filename: filename,
          url: url,
          uploadedAt: item.created_at ? new Date(item.created_at) :
                      item.uploaded_at ? new Date(item.uploaded_at) : new Date(),
          uploadedBy: item.direction === 'out' ? 'Agent' : 'Customer',
          conversationId: item.conversation_id || item.conversationId || null
        };
      }) : [];

      dispatch(fetchCustomerMediaSuccess(media));
    } catch (error) {
      dispatch(fetchCustomerMediaFail(
        error instanceof Error ? error.message : 'Failed to fetch customer media'
      ));
    }
  };
};

// System Messages Actions
export const fetchSystemMessagesRequest = () => ({
  type: constants.FETCH_SYSTEM_MESSAGES_REQUEST,
});

export const fetchSystemMessagesSuccess = (messages: SystemMessage[]) => ({
  type: constants.FETCH_SYSTEM_MESSAGES_SUCCESS,
  payload: messages,
});

export const fetchSystemMessagesFail = (error: string) => ({
  type: constants.FETCH_SYSTEM_MESSAGES_FAIL,
  payload: error,
});

export const fetchSystemMessages = (conversationId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchSystemMessagesRequest());

    try {
      // Call real API
      const apiResponse = await api.getSystemMessages(conversationId);

      // API returns paginated response with data array
      const messagesData = apiResponse?.data || [];

      // Transform API response to SystemMessage format
      const messages: SystemMessage[] = Array.isArray(messagesData) ? messagesData.map(item => ({
        id: item.id,
        wamid: item.wamid,
        direction: item.direction,
        type: item.type,
        body: item.body,
        created_at: item.created_at,
        delivered_at: item.delivered_at,
        read_at: item.read_at,
        sent_at: item.sent_at,
        send_status: item.send_status,
        metadata: item.metadata || {}
      })) : [];

      dispatch(fetchSystemMessagesSuccess(messages));
    } catch (error) {
      dispatch(fetchSystemMessagesFail(
        error instanceof Error ? error.message : 'Failed to fetch system messages'
      ));
    }
  };
};

// Contacts Actions
export const fetchContactsRequest = () => ({
  type: constants.FETCH_CONTACTS_REQUEST,
});

export const fetchContactsSuccess = (contacts: any[]) => ({
  type: constants.FETCH_CONTACTS_SUCCESS,
  payload: contacts,
});

export const fetchContactsFail = (error: string) => ({
  type: constants.FETCH_CONTACTS_FAIL,
  payload: error,
});

export const addContactSuccess = (contact: any) => ({
  type: constants.ADD_CONTACT_SUCCESS,
  payload: contact,
});

export const fetchContacts = () => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchContactsRequest());

    try {
      // Call real API to fetch all contacts
      const contacts = await api.listContacts();

      dispatch(fetchContactsSuccess(contacts));
    } catch (error) {
      dispatch(fetchContactsFail(
        error instanceof Error ? error.message : 'Failed to fetch contacts'
      ));
    }
  };
};

// Internal Notes Actions
export const fetchInternalNotesRequest = () => ({
  type: constants.FETCH_INTERNAL_NOTES_REQUEST,
});

export const fetchInternalNotesSuccess = (notes: InternalNote[]) => ({
  type: constants.FETCH_INTERNAL_NOTES_SUCCESS,
  payload: notes,
});

export const fetchInternalNotesFail = (error: string) => ({
  type: constants.FETCH_INTERNAL_NOTES_FAIL,
  payload: error,
});

export const fetchInternalNotes = (conversationId: string) => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchInternalNotesRequest());

    try {
      // Call real API
      const apiResponse = await api.getInternalNotes(conversationId);

      // API returns { success: true, data: { data: [...] } }
      const notesData = apiResponse?.data?.data || apiResponse?.data || [];

      // Transform API response to InternalNote format
      const notes: InternalNote[] = Array.isArray(notesData) ? notesData.map(item => ({
        id: item.id?.toString() || Date.now().toString(),
        body: item.body || '',
        conversation_id: item.conversation_id || parseInt(conversationId),
        created_at: item.created_at || new Date().toISOString(),
        updated_at: item.updated_at || new Date().toISOString(),
        direction: item.direction || 'out',
        type: item.type || 'note',
        metadata: item.metadata || { sender_id: 0, sender_name: 'Unknown' }
      })) : [];

      dispatch(fetchInternalNotesSuccess(notes));
    } catch (error) {
      dispatch(fetchInternalNotesFail(
        error instanceof Error ? error.message : 'Failed to fetch internal notes'
      ));
    }
  };
};
