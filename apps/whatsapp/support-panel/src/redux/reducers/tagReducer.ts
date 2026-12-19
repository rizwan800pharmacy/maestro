import { TagState } from '../types';
import * as constants from '../constants/tagConstants';

const initialState: TagState = {
  tags: [],
  loading: false,
  error: null,
};

export const tagReducer = (state = initialState, action: any): TagState => {
  switch (action.type) {
    case constants.FETCH_TAGS_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_TAGS_SUCCESS:
      return {
        ...state,
        loading: false,
        tags: action.payload,
        error: null,
      };

    case constants.FETCH_TAGS_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.ATTACH_TAGS_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.ATTACH_TAGS_SUCCESS:
      return {
        ...state,
        loading: false,
        error: null,
      };

    case constants.ATTACH_TAGS_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    default:
      return state;
  }
};