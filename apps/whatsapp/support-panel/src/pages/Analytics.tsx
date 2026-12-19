import React, { useState, useTransition, useDeferredValue, useCallback } from 'react';
import { AlertTriangle, MessageSquare, Activity, CheckCircle, Users } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { DateRange } from 'react-day-picker';

import { useAuth } from '@/contexts/AuthContext';

import AnalyticsHeader from '@/components/analytics/AnalyticsHeader';
import OverviewStats from '@/components/analytics/OverviewStats';
import AnalyticsTabs from '@/components/analytics/AnalyticsTabs';

import { useAnalyticsData } from '@/hooks/useAnalyticsData';
import { useAnalyticsComputation } from '@/hooks/useAnalyticsComputation';

const Analytics = () => {
  const { user } = useAuth();

  const [selectedDepartment, setSelectedDepartment] = useState('all');
  const [selectedDateRange, setSelectedDateRange] = useState<DateRange | undefined>();
  const [dateRange, setDateRange] = useState<DateRange | undefined>();
  const [selectedAssignmentType, setSelectedAssignmentType] = useState('all');
  const [selectedTransferType, setSelectedTransferType] = useState('all');

  const [isPending, startTransition] = useTransition();
  const deferredSelectedDepartment = useDeferredValue(selectedDepartment);

  const {
    conversations,
    agents,
    departments,
    loading,
    refreshing,
    timeoutData,
    assignmentData,
    transferData,
    agentAnalytics,
    customersData,
    handleRefresh
  } = useAnalyticsData();

  const { analytics, filteredAssignmentData, filteredTransferData } = useAnalyticsComputation({
    conversations,
    agents,
    departments,
    timeoutData,
    assignmentData,
    transferData,
    agentAnalytics,
    selectedDepartment: deferredSelectedDepartment,
    dateRange,
    selectedAssignmentType,
    selectedTransferType
  });

  const handleDepartmentChange = useCallback((department: string) => {
    if (department === selectedDepartment) return;

    startTransition(() => {
      setSelectedDepartment(department);
    });
  }, [selectedDepartment, startTransition]);

  const handleApplyDateRange = useCallback(() => {
    setDateRange(selectedDateRange);
  }, [selectedDateRange]);

  const handleClearDateRange = useCallback(() => {
    setSelectedDateRange(undefined);
    setDateRange(undefined);
  }, []);

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50 flex items-center justify-center">
        <div className="text-center rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-sky-500 mx-auto mb-4"></div>
          <p className="text-slate-600 font-medium">Loading Analytics...</p>
        </div>
      </div>
    );
  }

  if (!analytics) {
    return (
      <div className="min-h-screen bg-slate-50 flex items-center justify-center">
        <div className="text-center rounded-2xl border border-red-100 bg-white p-8 shadow-sm">
          <AlertTriangle className="w-16 h-16 mx-auto mb-4 text-red-400" />
          <p className="text-lg font-semibold text-slate-800">Unable to load dashboard data</p>
          <p className="text-sm text-slate-500 mt-1">Please check your connection and try again</p>
          <Button className="mt-4" onClick={handleRefresh} disabled={refreshing}>
            {refreshing ? 'Refreshing...' : 'Retry'}
          </Button>
        </div>
      </div>
    );
  }

  if (isPending) {
    return (
      <div className="min-h-screen bg-slate-50">
        <AnalyticsHeader
          selectedDepartment={selectedDepartment}
          setSelectedDepartment={handleDepartmentChange}
          selectedDateRange={selectedDateRange}
          setSelectedDateRange={setSelectedDateRange}
          onApplyDateRange={handleApplyDateRange}
          onClearDateRange={handleClearDateRange}
          handleRefresh={handleRefresh}
          refreshing={refreshing || isPending}
          departments={departments}
        />
        <div className="w-full px-4 sm:px-6 lg:px-8 py-8">
          <div className="flex items-center justify-center py-16 rounded-2xl border border-slate-200 bg-white">
            <div className="text-center">
              <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-sky-500 mx-auto mb-4"></div>
              <p className="text-sm text-slate-500">Updating analytics...</p>
            </div>
          </div>
        </div>
      </div>
    );
  }

  const stats = [
    {
      label: 'Total Conversations',
      value: analytics.totalConversations,
      icon: MessageSquare
    },
    {
      label: 'Active Conversations',
      value: analytics.activeConversations,
      icon: Activity
    },
    {
      label: 'Resolved Conversations',
      value: analytics.resolvedConversations,
      icon: CheckCircle
    },
    {
      label: 'Agents Online',
      value: analytics.agentsOnline,
      icon: Users
    }
  ];

  return (
    <div className="min-h-screen bg-slate-50">
      <AnalyticsHeader
        selectedDepartment={selectedDepartment}
        setSelectedDepartment={handleDepartmentChange}
        selectedDateRange={selectedDateRange}
        setSelectedDateRange={setSelectedDateRange}
        onApplyDateRange={handleApplyDateRange}
        onClearDateRange={handleClearDateRange}
        handleRefresh={handleRefresh}
        refreshing={refreshing || isPending}
        departments={departments}
      />

      <div className="w-full px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div className="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
          <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2 mb-5">
            <div>
              <h2 className="text-xl font-bold text-slate-900">Operations Snapshot</h2>
              <p className="text-sm text-slate-500">Realtime view of workload and service performance.</p>
            </div>
            <p className="text-xs text-slate-500">Signed in as: <span className="font-semibold text-slate-700">{user?.name || 'User'}</span></p>
          </div>
          <OverviewStats stats={stats} />
        </div>

        <AnalyticsTabs
          analytics={analytics}
          selectedDepartment={deferredSelectedDepartment}
          conversations={conversations}
          agentAnalytics={agentAnalytics}
          filteredAssignmentData={filteredAssignmentData}
          filteredTransferData={filteredTransferData}
          agents={agents}
          departments={departments}
          selectedAssignmentType={selectedAssignmentType}
          setSelectedAssignmentType={setSelectedAssignmentType}
          selectedTransferType={selectedTransferType}
          setSelectedTransferType={setSelectedTransferType}
          customersData={customersData}
          dateRange={dateRange}
        />
      </div>
    </div>
  );
};

export default Analytics;
