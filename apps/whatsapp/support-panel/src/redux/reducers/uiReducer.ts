import { UIState } from '../types';
import * as uiConstants from '../constants/uiConstants';

const getInitialTheme = (): 'light' | 'dark' | 'system' => {
  // Check localStorage first
  const saved = localStorage.getItem('theme') as 'light' | 'dark' | 'system';
  if (saved) return saved;
  
  // Check system preference
  if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
    return 'dark';
  }
  return 'light';
};

const initialState: UIState = {
  showCustomerCard: false,
  messageSearchQuery: '',
  theme: getInitialTheme(),
};

const uiReducer = (state = initialState, action: any): UIState => {
  switch (action.type) {
    case uiConstants.TOGGLE_CUSTOMER_CARD:
      return {
        ...state,
        showCustomerCard: !state.showCustomerCard,
      };

    case uiConstants.SET_CUSTOMER_CARD:
      return {
        ...state,
        showCustomerCard: action.payload,
      };

    case uiConstants.SET_MESSAGE_SEARCH_QUERY:
      return {
        ...state,
        messageSearchQuery: action.payload,
      };

    case uiConstants.SET_THEME:
      return {
        ...state,
        theme: action.payload,
      };

    case uiConstants.TOGGLE_THEME:
      return {
        ...state,
        theme: state.theme === 'light' ? 'dark' : 'light',
      };

    default:
      return state;
  }
};

export default uiReducer;
