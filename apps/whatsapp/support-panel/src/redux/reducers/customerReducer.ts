import * as constants from '../constants/customerConstants';
import type {
  CustomerProfile,
  CustomerNote,
  CustomerOrder,
  CustomerInteraction,
  CustomerMedia,
  SystemMessage,
  InternalNote
} from '../types';

interface CustomerState {
  // Current customer data
  currentCustomer: CustomerProfile | null;
  customerNotes: CustomerNote[];
  internalNotes: InternalNote[];
  customerOrders: CustomerOrder[];
  customerInteractions: CustomerInteraction[];
  customerMedia: CustomerMedia[];
  systemMessages: SystemMessage[];

  // Contacts list for fast search
  contacts: any[];
  contactsLoading: boolean;
  contactsError: string | null;

  // Search functionality
  searchResults: CustomerProfile[];
  searchQuery: string;

  // Loading states
  loading: boolean;
  notesLoading: boolean;
  internalNotesLoading: boolean;
  ordersLoading: boolean;
  interactionsLoading: boolean;
  mediaLoading: boolean;
  systemMessagesLoading: boolean;
  searchLoading: boolean;

  // Error states
  error: string | null;
  notesError: string | null;
  internalNotesError: string | null;
  ordersError: string | null;
  interactionsError: string | null;
  mediaError: string | null;
  systemMessagesError: string | null;
  searchError: string | null;
}

const initialState: CustomerState = {
  currentCustomer: null,
  customerNotes: [],
  internalNotes: [],
  customerOrders: [],
  customerInteractions: [],
  customerMedia: [],
  systemMessages: [],
  contacts: [],
  contactsLoading: false,
  contactsError: null,
  searchResults: [],
  searchQuery: '',
  loading: false,
  notesLoading: false,
  internalNotesLoading: false,
  ordersLoading: false,
  interactionsLoading: false,
  mediaLoading: false,
  systemMessagesLoading: false,
  searchLoading: false,
  error: null,
  notesError: null,
  internalNotesError: null,
  ordersError: null,
  interactionsError: null,
  mediaError: null,
  systemMessagesError: null,
  searchError: null,
};

const customerReducer = (state = initialState, action: any): CustomerState => {
  switch (action.type) {
    // Customer Profile
    case constants.FETCH_CUSTOMER_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_CUSTOMER_SUCCESS:
      return {
        ...state,
        loading: false,
        currentCustomer: action.payload,
        error: null,
      };

    case constants.FETCH_CUSTOMER_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.UPDATE_CUSTOMER_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.UPDATE_CUSTOMER_SUCCESS:
      return {
        ...state,
        loading: false,
        currentCustomer: state.currentCustomer && state.currentCustomer.id === action.payload.id
          ? action.payload
          : state.currentCustomer,
        error: null,
      };

    case constants.UPDATE_CUSTOMER_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.CREATE_CUSTOMER_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.CREATE_CUSTOMER_SUCCESS:
      return {
        ...state,
        loading: false,
        currentCustomer: action.payload,
        error: null,
      };

    case constants.CREATE_CUSTOMER_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    // Customer Search
    case constants.SEARCH_CUSTOMERS_REQUEST:
      return {
        ...state,
        searchLoading: true,
        searchError: null,
      };

    case constants.SEARCH_CUSTOMERS_SUCCESS:
      return {
        ...state,
        searchLoading: false,
        searchResults: action.payload.customers,
        searchQuery: action.payload.query,
        searchError: null,
      };

    case constants.SEARCH_CUSTOMERS_FAIL:
      return {
        ...state,
        searchLoading: false,
        searchError: action.payload,
      };

    case constants.CLEAR_CUSTOMER_SEARCH:
      return {
        ...state,
        searchResults: [],
        searchQuery: '',
        searchError: null,
      };

    // Customer Orders
    case constants.FETCH_CUSTOMER_ORDERS_REQUEST:
      return {
        ...state,
        ordersLoading: true,
        ordersError: null,
      };

    case constants.FETCH_CUSTOMER_ORDERS_SUCCESS:
      return {
        ...state,
        ordersLoading: false,
        customerOrders: action.payload,
        ordersError: null,
      };

    case constants.FETCH_CUSTOMER_ORDERS_FAIL:
      return {
        ...state,
        ordersLoading: false,
        ordersError: action.payload,
      };

    // Customer Interactions
    case constants.FETCH_CUSTOMER_INTERACTIONS_REQUEST:
      return {
        ...state,
        interactionsLoading: true,
        interactionsError: null,
      };

    case constants.FETCH_CUSTOMER_INTERACTIONS_SUCCESS:
      return {
        ...state,
        interactionsLoading: false,
        customerInteractions: action.payload,
        interactionsError: null,
      };

    case constants.FETCH_CUSTOMER_INTERACTIONS_FAIL:
      return {
        ...state,
        interactionsLoading: false,
        interactionsError: action.payload,
      };

    // Customer Notes
    case constants.FETCH_CUSTOMER_NOTES_REQUEST:
      return {
        ...state,
        notesLoading: true,
        notesError: null,
      };

    case constants.FETCH_CUSTOMER_NOTES_SUCCESS:
      return {
        ...state,
        notesLoading: false,
        customerNotes: action.payload,
        notesError: null,
      };

    case constants.FETCH_CUSTOMER_NOTES_FAIL:
      return {
        ...state,
        notesLoading: false,
        notesError: action.payload,
      };

    case constants.ADD_CUSTOMER_NOTE_REQUEST:
      return {
        ...state,
        notesLoading: true,
        notesError: null,
      };

    case constants.ADD_CUSTOMER_NOTE_SUCCESS:
      return {
        ...state,
        notesLoading: false,
        customerNotes: [action.payload, ...state.customerNotes],
        notesError: null,
      };

    case constants.ADD_CUSTOMER_NOTE_FAIL:
      return {
        ...state,
        notesLoading: false,
        notesError: action.payload,
      };

    case constants.UPDATE_CUSTOMER_NOTE_REQUEST:
      return {
        ...state,
        notesLoading: true,
        notesError: null,
      };

    case constants.UPDATE_CUSTOMER_NOTE_SUCCESS:
      return {
        ...state,
        notesLoading: false,
        customerNotes: state.customerNotes.map(note =>
          note.id === action.payload.id ? action.payload : note
        ),
        notesError: null,
      };

    case constants.UPDATE_CUSTOMER_NOTE_FAIL:
      return {
        ...state,
        notesLoading: false,
        notesError: action.payload,
      };

    case constants.DELETE_CUSTOMER_NOTE_REQUEST:
      return {
        ...state,
        notesLoading: true,
        notesError: null,
      };

    case constants.DELETE_CUSTOMER_NOTE_SUCCESS:
      return {
        ...state,
        notesLoading: false,
        customerNotes: state.customerNotes.filter(note => note.id !== action.payload),
        notesError: null,
      };

    case constants.DELETE_CUSTOMER_NOTE_FAIL:
      return {
        ...state,
        notesLoading: false,
        notesError: action.payload,
      };

    // Customer Media
    case constants.FETCH_CUSTOMER_MEDIA_REQUEST:
      return {
        ...state,
        mediaLoading: true,
        mediaError: null,
      };

    case constants.FETCH_CUSTOMER_MEDIA_SUCCESS:
      return {
        ...state,
        mediaLoading: false,
        customerMedia: action.payload,
        mediaError: null,
      };

    case constants.FETCH_CUSTOMER_MEDIA_FAIL:
      return {
        ...state,
        mediaLoading: false,
        mediaError: action.payload,
      };

    // System Messages
    case constants.FETCH_SYSTEM_MESSAGES_REQUEST:
      return {
        ...state,
        systemMessagesLoading: true,
        systemMessagesError: null,
      };

    case constants.FETCH_SYSTEM_MESSAGES_SUCCESS:
      return {
        ...state,
        systemMessagesLoading: false,
        systemMessages: action.payload,
        systemMessagesError: null,
      };

    case constants.FETCH_SYSTEM_MESSAGES_FAIL:
      return {
        ...state,
        systemMessagesLoading: false,
        systemMessagesError: action.payload,
      };

    // Internal Notes
    case constants.FETCH_INTERNAL_NOTES_REQUEST:
      return {
        ...state,
        internalNotesLoading: true,
        internalNotesError: null,
      };

    case constants.FETCH_INTERNAL_NOTES_SUCCESS:
      return {
        ...state,
        internalNotesLoading: false,
        internalNotes: action.payload,
        internalNotesError: null,
      };

    case constants.FETCH_INTERNAL_NOTES_FAIL:
      return {
        ...state,
        internalNotesLoading: false,
        internalNotesError: action.payload,
      };

    // Contacts
    case constants.FETCH_CONTACTS_REQUEST:
      return {
        ...state,
        contactsLoading: true,
        contactsError: null,
      };

    case constants.FETCH_CONTACTS_SUCCESS:
      return {
        ...state,
        contactsLoading: false,
        contacts: action.payload,
        contactsError: null,
      };

    case constants.FETCH_CONTACTS_FAIL:
      return {
        ...state,
        contactsLoading: false,
        contactsError: action.payload,
      };

    case constants.ADD_CONTACT_SUCCESS:
      return {
        ...state,
        contacts: [action.payload, ...state.contacts],
      };

    default:
      return state;
  }
};

export default customerReducer;
