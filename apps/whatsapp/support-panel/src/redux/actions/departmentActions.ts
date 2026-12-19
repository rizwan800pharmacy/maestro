import { Dispatch } from 'redux';
import { Department } from '../types';
import { api } from '@/services/http';

// Department Action Types
export const FETCH_DEPARTMENTS_REQUEST = 'FETCH_DEPARTMENTS_REQUEST';
export const FETCH_DEPARTMENTS_SUCCESS = 'FETCH_DEPARTMENTS_SUCCESS';
export const FETCH_DEPARTMENTS_FAIL = 'FETCH_DEPARTMENTS_FAIL';

// Department Actions
export const fetchDepartmentsRequest = () => ({
  type: FETCH_DEPARTMENTS_REQUEST,
});

export const fetchDepartmentsSuccess = (departments: Department[]) => ({
  type: FETCH_DEPARTMENTS_SUCCESS,
  payload: departments,
});

export const fetchDepartmentsFail = (error: string) => ({
  type: FETCH_DEPARTMENTS_FAIL,
  payload: error,
});

export const fetchDepartments = () => {
  return async (dispatch: Dispatch) => {
    dispatch(fetchDepartmentsRequest());

    try {
      const response = await api.listDepartments();

      // Handle Laravel API response structure - can be { data: [...] } or just [...]
      const departments = Array.isArray(response) ? response :
                         Array.isArray(response?.data) ? response.data : [];

      dispatch(fetchDepartmentsSuccess(departments));
    } catch (error) {
      console.error('📡 Error fetching departments:', error);
      dispatch(fetchDepartmentsFail(
        error instanceof Error ? error.message : 'Failed to fetch departments'
      ));
    }
  };
};