import { FilterState } from '../types';
import * as constants from '../constants/chatConstants';

const initialState: FilterState = {
  activeFilter: 'mine',
  activeTypes: [],
  activeTags: [],
  searchQuery: '',
};

const filterReducer = (state = initialState, action: any): FilterState => {
  switch (action.type) {
    case constants.SET_ACTIVE_FILTER:
      return {
        ...state,
        activeFilter: action.payload,
      };

    case constants.SET_ACTIVE_TYPES:
      return {
        ...state,
        activeTypes: action.payload,
      };

    case constants.SET_ACTIVE_TAGS:
      return {
        ...state,
        activeTags: action.payload,
      };

    case constants.SET_SEARCH_QUERY:
      return {
        ...state,
        searchQuery: action.payload,
      };

    default:
      return state;
  }
};

export default filterReducer;
