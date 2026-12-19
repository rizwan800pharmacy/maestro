import * as constants from '../constants/filterConstants';

// Filter State Actions
export const setActiveFilter = (filter: string) => ({
  type: constants.SET_ACTIVE_FILTER,
  payload: filter,
});

export const clearActiveFilter = () => ({
  type: constants.CLEAR_ACTIVE_FILTER,
});

// Type Filter Actions
export const setActiveTypes = (types: string[]) => ({
  type: constants.SET_ACTIVE_TYPES,
  payload: types,
});

export const addActiveType = (type: string) => ({
  type: constants.ADD_ACTIVE_TYPE,
  payload: type,
});

export const removeActiveType = (type: string) => ({
  type: constants.REMOVE_ACTIVE_TYPE,
  payload: type,
});

export const clearActiveTypes = () => ({
  type: constants.CLEAR_ACTIVE_TYPES,
});

// Tag Filter Actions
export const setActiveTags = (tags: string[]) => ({
  type: constants.SET_ACTIVE_TAGS,
  payload: tags,
});

export const addActiveTag = (tag: string) => ({
  type: constants.ADD_ACTIVE_TAG,
  payload: tag,
});

export const removeActiveTag = (tag: string) => ({
  type: constants.REMOVE_ACTIVE_TAG,
  payload: tag,
});

export const clearActiveTags = () => ({
  type: constants.CLEAR_ACTIVE_TAGS,
});

// Search Actions
export const setSearchQuery = (query: string) => ({
  type: constants.SET_SEARCH_QUERY,
  payload: query,
});

export const clearSearchQuery = () => ({
  type: constants.CLEAR_SEARCH_QUERY,
});

// Filter Preset Actions
export const saveFilterPreset = (name: string, filters: any) => ({
  type: constants.SAVE_FILTER_PRESET,
  payload: { name, filters },
});

export const loadFilterPreset = (name: string) => ({
  type: constants.LOAD_FILTER_PRESET,
  payload: name,
});

export const deleteFilterPreset = (name: string) => ({
  type: constants.DELETE_FILTER_PRESET,
  payload: name,
});

// Advanced Filter Actions
export const setDateRangeFilter = (startDate: Date, endDate: Date) => ({
  type: constants.SET_DATE_RANGE_FILTER,
  payload: { startDate, endDate },
});

export const setAgentFilter = (agentId: string) => ({
  type: constants.SET_AGENT_FILTER,
  payload: agentId,
});

export const setStatusFilter = (status: string) => ({
  type: constants.SET_STATUS_FILTER,
  payload: status,
});

export const setChannelFilter = (channel: string) => ({
  type: constants.SET_CHANNEL_FILTER,
  payload: channel,
});

export const setSlaStatusFilter = (slaStatus: string) => ({
  type: constants.SET_SLA_STATUS_FILTER,
  payload: slaStatus,
});

// Clear All Filters
export const clearAllFilters = () => ({
  type: constants.CLEAR_ALL_FILTERS,
});
