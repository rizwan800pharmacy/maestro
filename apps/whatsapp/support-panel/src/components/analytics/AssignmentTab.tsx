import React from 'react';
import { User, Filter } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Pagination, PaginationContent, PaginationItem, PaginationLink, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

interface AssignmentTabProps {
  filteredAssignmentData: any[];
  assignmentPage: number;
  setAssignmentPage: (page: number) => void;
  itemsPerPage: number;
  agents: any[];
  departments: any[];
  conversations: any[];
  selectedAssignmentType: string;
  setSelectedAssignmentType: (type: string) => void;
}

const AssignmentTab: React.FC<AssignmentTabProps> = ({
  filteredAssignmentData,
  assignmentPage,
  setAssignmentPage,
  itemsPerPage,
  agents,
  departments,
  conversations,
  selectedAssignmentType,
  setSelectedAssignmentType
}) => {
  return (
    <div className="space-y-6">
      {/* Assignment Type Filter */}
      <div className="flex items-center gap-4">
        <div className="flex items-center gap-2">
          <Filter className="w-4 h-4" />
          <span className="text-sm font-medium">Filter by Assignment Type:</span>
        </div>
        <Select value={selectedAssignmentType} onValueChange={setSelectedAssignmentType}>
          <SelectTrigger className="w-64">
            <SelectValue placeholder="Select assignment type" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All Assignment Types</SelectItem>
            <SelectItem value="Department Selection Timeout">Department Selection Timeout</SelectItem>
            <SelectItem value="No Reply Timeout">No Reply Timeout</SelectItem>
            <SelectItem value="Manual Transfer">Manual Transfer</SelectItem>
            <SelectItem value="Department Selected">Department Selected</SelectItem>
          </SelectContent>
        </Select>
      </div>

      {/* Assignment Analytics */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <User className="w-5 h-5" />
            Assignment Analytics
          </CardTitle>
          <CardDescription>Analysis of conversation assignments and timeouts</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-6">
            {/* Assignment Types Breakdown */}
            <div>
              <h4 className="text-sm font-medium mb-4">Assignment Types</h4>
              <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
                {(() => {
                  const assignmentTypes = filteredAssignmentData.reduce((acc, msg) => {
                    let type = msg.body || 'Unknown';
                    // Categorize types better - treat any non-system type as Manual Transfer
                    if (type === 'dept_select_timeout') type = 'Department Selection Timeout';
                    else if (type === 'no_reply_timeout') type = 'No Reply Timeout';
                    else if (type === 'dept_selected') type = 'Department Selected';
                    else if (type.includes('Can you check this customer') || type === 'Unknown' || (type !== 'dept_select_timeout' && type !== 'no_reply_timeout' && type !== 'dept_selected')) {
                      type = 'Manual Transfer';
                    }
                    acc[type] = (acc[type] || 0) + 1;
                    return acc;
                  }, {} as Record<string, number>);

                  return Object.entries(assignmentTypes).map(([type, count]: [string, number]) => (
                    <div key={type} className="text-center p-3 bg-muted/50 rounded-lg border">
                      <div className="text-lg font-bold text-primary">{count}</div>
                      <div className="text-xs text-muted-foreground">{type}</div>
                    </div>
                  ));
                })()}
              </div>
            </div>

            {/* Assignment Timeline */}
            <div>
              <h4 className="text-sm font-medium mb-4">Recent Assignments</h4>
              <div className="space-y-3 max-h-96 overflow-y-auto">
                {(() => {
                  const startIndex = (assignmentPage - 1) * itemsPerPage;
                  const endIndex = startIndex + itemsPerPage;
                  const paginatedAssignments = filteredAssignmentData.slice(startIndex, endIndex);

                  return paginatedAssignments.map((msg, index) => {
                    const assignedTo = agents.find(agent => agent.id?.toString() === msg.metadata?.assigned_to_id?.toString());
                    const assignedFrom = agents.find(agent => agent.id?.toString() === msg.metadata?.assigned_from_id?.toString());
                    const department = departments.find(dept => dept.id?.toString() === msg.metadata?.department_id?.toString());
                    const conversation = conversations.find(conv => conv.id?.toString() === msg.conversation_id?.toString());
                    const customerInfo = conversation?.customerName || conversation?.phone || `Conv: ${msg.conversation_id}`;

                    return (
                      <div
                        key={msg.id || index}
                        className="flex items-start gap-3 p-3 bg-muted/30 rounded-lg"
                      >
                        <div className={`w-2 h-2 rounded-full mt-2 ${
                          msg.body?.includes('timeout') ? 'bg-red-500' : 'bg-blue-500'
                        }`} />
                        <div className="flex-1">
                          <p className="text-sm text-foreground">
                            {(() => {
                              let type = msg.body || 'Unknown';
                              // Categorize types better - treat any non-system type as Manual Transfer
                              if (type === 'dept_select_timeout') type = 'Department Selection Timeout';
                              else if (type === 'no_reply_timeout') type = 'No Reply Timeout';
                              else if (type === 'dept_selected') type = 'Department Selected';
                              else if (type.includes('Can you check this customer') || type === 'Unknown' || (type !== 'dept_select_timeout' && type !== 'no_reply_timeout' && type !== 'dept_selected')) {
                                type = 'Manual Transfer';
                              }
                              return type;
                            })()} - {assignedTo?.name || 'Unknown Agent'}
                          </p>
                          {msg.body && !['dept_select_timeout', 'no_reply_timeout', 'dept_selected'].includes(msg.body) && !msg.body.includes('Can you check this customer') && msg.body !== 'Unknown' && (
                            <p className="text-sm text-muted-foreground mt-1 italic">
                              Note: "{msg.body}"
                            </p>
                          )}
                          <div className="flex items-center gap-2 mt-1">
                            <Badge variant="default" className="text-xs">
                              {customerInfo}
                            </Badge>
                            {assignedFrom && (
                              <Badge variant="outline" className="text-xs">
                                From: {assignedFrom.name}
                              </Badge>
                            )}
                            {department && (
                              <Badge variant="secondary" className="text-xs">
                                {department.name}
                              </Badge>
                            )}
                          </div>
                          <p className="text-xs text-muted-foreground mt-1">
                            {new Date(msg.created_at).toLocaleString()}
                          </p>
                        </div>
                      </div>
                    );
                  });
                })()}
              </div>
              {/* Assignment Pagination */}
              {filteredAssignmentData.length > itemsPerPage && (
                <Pagination className="mt-4">
                  <PaginationContent>
                    <PaginationItem>
                      <PaginationPrevious
                        onClick={() => setAssignmentPage(Math.max(1, assignmentPage - 1))}
                        className={assignmentPage === 1 ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
                      />
                    </PaginationItem>
                    <PaginationItem>
                      <span className="text-sm text-muted-foreground px-3">
                        Page {assignmentPage} of {Math.ceil(filteredAssignmentData.length / itemsPerPage)}
                      </span>
                    </PaginationItem>
                    <PaginationItem>
                      <PaginationNext
                        onClick={() => setAssignmentPage(Math.min(Math.ceil(filteredAssignmentData.length / itemsPerPage), assignmentPage + 1))}
                        className={assignmentPage === Math.ceil(filteredAssignmentData.length / itemsPerPage) ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
                      />
                    </PaginationItem>
                  </PaginationContent>
                </Pagination>
              )}
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export default AssignmentTab;