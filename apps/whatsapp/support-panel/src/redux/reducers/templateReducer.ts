import * as constants from '../constants/templateConstants';
import { TemplateState } from '../types';

const initialState: TemplateState = {
  templates: [],
  loading: false,
  error: null,
};

export default function templateReducer(state = initialState, action: any): TemplateState {
  switch (action.type) {
    case constants.FETCH_TEMPLATES_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.FETCH_TEMPLATES_SUCCESS:
      return {
        ...state,
        loading: false,
        templates: action.payload,
        error: null,
      };

    case constants.FETCH_TEMPLATES_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    case constants.SEND_TEMPLATE_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case constants.SEND_TEMPLATE_SUCCESS:
      return {
        ...state,
        loading: false,
        error: null,
      };

    case constants.SEND_TEMPLATE_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    default:
      return state;
  }
}
