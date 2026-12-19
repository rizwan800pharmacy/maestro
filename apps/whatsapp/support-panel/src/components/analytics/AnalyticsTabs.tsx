import React, { useState, useEffect } from 'react';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';

import OverviewTab from './OverviewTab';
import AgentsTab from './AgentsTab';
import AnalyticsTab from './AnalyticsTab';
import AssignmentTab from './AssignmentTab';
import TransferTab from './TransferTab';
import CustomersTab from './CustomersTab';

interface AnalyticsTabsProps {
  analytics: any;
  selectedDepartment: string;
  conversations: any[];
  agentAnalytics: any;
  filteredAssignmentData: any[];
  filteredTransferData: any[];
  agents: any[];
  departments: any[];
  selectedAssignmentType: string;
  setSelectedAssignmentType: (type: string) => void;
  selectedTransferType: string;
  setSelectedTransferType: (type: string) => void;
  customersData: any[];
  dateRange: any;
}

const tabStyles =
  'data-[state=active]:bg-white data-[state=active]:text-slate-900 data-[state=active]:shadow-sm rounded-xl px-3 py-2.5 text-slate-600';

const AnalyticsTabs: React.FC<AnalyticsTabsProps> = ({
  analytics,
  selectedDepartment,
  conversations,
  agentAnalytics,
  filteredAssignmentData,
  filteredTransferData,
  agents,
  departments,
  selectedAssignmentType,
  setSelectedAssignmentType,
  selectedTransferType,
  setSelectedTransferType,
  customersData,
  dateRange
}) => {
  const [assignmentPage, setAssignmentPage] = useState(1);
  const [transferPage, setTransferPage] = useState(1);
  const itemsPerPage = 20;

  useEffect(() => {
    setAssignmentPage(1);
  }, [filteredAssignmentData, selectedAssignmentType]);

  useEffect(() => {
    setTransferPage(1);
  }, [filteredTransferData, selectedTransferType]);

  return (
    <div className="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-6">
      <Tabs defaultValue="overview" className="space-y-6">
        <TabsList className="grid w-full grid-cols-2 md:grid-cols-3 xl:grid-cols-6 h-auto gap-2 rounded-2xl bg-slate-100 p-2">
          <TabsTrigger value="overview" className={tabStyles}>Overview</TabsTrigger>
          <TabsTrigger value="agents" className={tabStyles}>Team</TabsTrigger>
          <TabsTrigger value="analytics" className={tabStyles}>Trends</TabsTrigger>
          <TabsTrigger value="assignment" className={tabStyles}>Assignments</TabsTrigger>
          <TabsTrigger value="transfer" className={tabStyles}>Transfers</TabsTrigger>
          <TabsTrigger value="customers" className={tabStyles}>Customers</TabsTrigger>
        </TabsList>

        <TabsContent value="overview" className="space-y-6">
          <OverviewTab
            analytics={analytics}
            selectedDepartment={selectedDepartment}
            conversations={conversations}
          />
        </TabsContent>

        <TabsContent value="agents" className="space-y-6">
          <AgentsTab analytics={analytics} agentAnalytics={agentAnalytics} />
        </TabsContent>

        <TabsContent value="analytics" className="space-y-6">
          <AnalyticsTab analytics={analytics} />
        </TabsContent>

        <TabsContent value="assignment" className="space-y-6">
          <AssignmentTab
            filteredAssignmentData={filteredAssignmentData}
            assignmentPage={assignmentPage}
            setAssignmentPage={setAssignmentPage}
            itemsPerPage={itemsPerPage}
            agents={agents}
            departments={departments}
            conversations={conversations}
            selectedAssignmentType={selectedAssignmentType}
            setSelectedAssignmentType={setSelectedAssignmentType}
          />
        </TabsContent>

        <TabsContent value="transfer" className="space-y-6">
          <TransferTab
            filteredTransferData={filteredTransferData}
            transferPage={transferPage}
            setTransferPage={setTransferPage}
            itemsPerPage={itemsPerPage}
            agents={agents}
            departments={departments}
            conversations={conversations}
            selectedTransferType={selectedTransferType}
            setSelectedTransferType={setSelectedTransferType}
          />
        </TabsContent>

        <TabsContent value="customers" className="space-y-6">
          <CustomersTab customersData={customersData} dateRange={dateRange} />
        </TabsContent>
      </Tabs>
    </div>
  );
};

export default AnalyticsTabs;
