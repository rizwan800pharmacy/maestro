import { DepartmentState } from '../types';
import { FETCH_DEPARTMENTS_REQUEST, FETCH_DEPARTMENTS_SUCCESS, FETCH_DEPARTMENTS_FAIL } from '../actions/departmentActions';

const initialState: DepartmentState = {
  departments: [],
  loading: false,
  error: null,
};

const departmentReducer = (state = initialState, action: any): DepartmentState => {
  switch (action.type) {
    case FETCH_DEPARTMENTS_REQUEST:
      return {
        ...state,
        loading: true,
        error: null,
      };

    case FETCH_DEPARTMENTS_SUCCESS:
      return {
        ...state,
        loading: false,
        departments: action.payload,
        error: null,
      };

    case FETCH_DEPARTMENTS_FAIL:
      return {
        ...state,
        loading: false,
        error: action.payload,
      };

    default:
      return state;
  }
};

export default departmentReducer;