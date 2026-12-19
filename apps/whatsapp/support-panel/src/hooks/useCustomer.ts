import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { useEffect } from 'react';
import {
  fetchCustomer,
  updateCustomer,
  searchCustomers,
  clearCustomerSearch,
  fetchCustomerOrders,
  fetchCustomerInteractions,
  fetchCustomerNotes,
  addCustomerNote,
  fetchCustomerMedia
} from '@/redux/actions/customerActions';

export const useCustomer = () => {
  const dispatch = useAppDispatch();
  
  // Select customer state from Redux
  const {
    currentCustomer,
    customerNotes,
    customerOrders,
    customerInteractions,
    customerMedia,
    searchResults,
    searchQuery,
    loading,
    notesLoading,
    ordersLoading,
    interactionsLoading,
    mediaLoading,
    searchLoading,
    error,
    notesError,
    ordersError,
    interactionsError,
    mediaError,
    searchError
  } = useAppSelector(state => state.customers);

  // Customer management functions
  const loadCustomer = (customerId: string) => {
    dispatch(fetchCustomer(customerId));
    // Load related data
    dispatch(fetchCustomerOrders(customerId));
    dispatch(fetchCustomerInteractions(customerId));
    dispatch(fetchCustomerNotes(customerId));
    dispatch(fetchCustomerMedia(customerId));
  };

  const updateCustomerProfile = (customerId: string, updates: any) => {
    dispatch(updateCustomer(customerId, updates));
  };

  const searchForCustomers = (query: string) => {
    if (query.trim()) {
      dispatch(searchCustomers(query));
    } else {
      dispatch(clearCustomerSearch());
    }
  };

  const clearSearch = () => {
    dispatch(clearCustomerSearch());
  };

  const addNote = (customerId: string, content: string, type: 'general' | 'medical' | 'delivery' | 'complaint' | 'compliment', createdBy: string) => {
    dispatch(addCustomerNote(customerId, content, type, createdBy));
  };

  // Helper functions
  const getOrderTotal = () => {
    return customerOrders.reduce((total, order) => total + order.total, 0);
  };

  const getAverageRating = () => {
    const ratedInteractions = customerInteractions.filter(interaction => interaction.rating);
    if (ratedInteractions.length === 0) return 0;
    
    const totalRating = ratedInteractions.reduce((sum, interaction) => sum + (interaction.rating || 0), 0);
    return totalRating / ratedInteractions.length;
  };

  const getLatestOrder = () => {
    if (customerOrders.length === 0) return null;
    return customerOrders.sort((a, b) => b.date.getTime() - a.date.getTime())[0];
  };

  const getMedicalConditions = () => {
    return currentCustomer?.medicalConditions || [];
  };

  const getCustomerTags = () => {
    return currentCustomer?.tags || [];
  };

  const isVIPCustomer = () => {
    return getCustomerTags().includes('vip');
  };

  const hasUrgentTags = () => {
    const urgentTags = ['urgent', 'priority', 'complaint'];
    return getCustomerTags().some(tag => urgentTags.includes(tag));
  };

  return {
    // State
    currentCustomer,
    customerNotes,
    customerOrders,
    customerInteractions,
    customerMedia,
    searchResults,
    searchQuery,
    
    // Loading states
    loading,
    notesLoading,
    ordersLoading,
    interactionsLoading,
    mediaLoading,
    searchLoading,
    
    // Error states
    error,
    notesError,
    ordersError,
    interactionsError,
    mediaError,
    searchError,
    
    // Actions
    loadCustomer,
    updateCustomerProfile,
    searchForCustomers,
    clearSearch,
    addNote,
    
    // Computed values
    orderTotal: getOrderTotal(),
    averageRating: getAverageRating(),
    latestOrder: getLatestOrder(),
    medicalConditions: getMedicalConditions(),
    customerTags: getCustomerTags(),
    isVIP: isVIPCustomer(),
    hasUrgent: hasUrgentTags(),
  };
};
