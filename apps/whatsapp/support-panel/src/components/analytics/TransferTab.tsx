import React from 'react';
import { ArrowLeft, Filter } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Pagination, PaginationContent, PaginationItem, PaginationLink, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

interface TransferTabProps {
  filteredTransferData: any[];
  transferPage: number;
  setTransferPage: (page: number) => void;
  itemsPerPage: number;
  agents: any[];
  departments: any[];
  conversations: any[];
  selectedTransferType: string;
  setSelectedTransferType: (type: string) => void;
}

const TransferTab: React.FC<TransferTabProps> = ({
  filteredTransferData,
  transferPage,
  setTransferPage,
  itemsPerPage,
  agents,
  departments,
  conversations,
  selectedTransferType,
  setSelectedTransferType
}) => {
  return (
    <div className="space-y-6">
      {/* Transfer Type Filter */}
      <div className="flex items-center gap-4">
        <div className="flex items-center gap-2">
          <Filter className="w-4 h-4" />
          <span className="text-sm font-medium">Filter by Transfer Type:</span>
        </div>
        <Select value={selectedTransferType} onValueChange={setSelectedTransferType}>
          <SelectTrigger className="w-64">
            <SelectValue placeholder="Select transfer type" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="all">All Transfer Types</SelectItem>
            <SelectItem value="Specialist Knowledge">Specialist Knowledge</SelectItem>
            <SelectItem value="Department Transfer">Department Transfer</SelectItem>
            <SelectItem value="Other Reasons">Other Reasons</SelectItem>
            <SelectItem value="Language preference">Language preference</SelectItem>
            <SelectItem value="Customer request">Customer request</SelectItem>
            <SelectItem value="Agent unavailable">Agent unavailable</SelectItem>
            <SelectItem value="Track My Order - Dept Selected">Track My Order - Dept Selected</SelectItem>
            <SelectItem value="Escalation required">Escalation required</SelectItem>
            <SelectItem value="Unknown">Unknown</SelectItem>
          </SelectContent>
        </Select>
      </div>

      {/* Transfer Analytics */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <ArrowLeft className="w-5 h-5" />
            Transfer Analytics
          </CardTitle>
          <CardDescription>Analysis of conversation transfers between agents and departments</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-6">
            {/* Transfer Summary */}
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div className="text-center p-4 bg-muted/50 rounded-lg border">
                <div className="text-2xl font-bold text-primary">{filteredTransferData.length}</div>
                <div className="text-sm text-muted-foreground">Total Transfers</div>
              </div>
              <div className="text-center p-4 bg-muted/50 rounded-lg border">
                <div className="text-2xl font-bold text-green-600">
                  {filteredTransferData.filter(msg => msg.send_status === 'sent').length}
                </div>
                <div className="text-sm text-muted-foreground">Successful</div>
              </div>
              <div className="text-center p-4 bg-muted/50 rounded-lg border">
                <div className="text-2xl font-bold text-orange-600">
                  {filteredTransferData.filter(msg => msg.send_status === 'queued').length}
                </div>
                <div className="text-sm text-muted-foreground">Pending</div>
              </div>
            </div>

            {/* Transfer Types Breakdown */}
            <div>
              <h4 className="text-sm font-medium mb-4">Transfer Types</h4>
              <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
                {(() => {
                  const transferTypes = filteredTransferData.reduce((acc, msg) => {
                    let type = msg.metadata?.reason || 'Unknown';
                    // Categorize types better
                    if (type === 'Specialist knowledge needed') type = 'Specialist Knowledge';
                    else if (type === 'Dummy Department') type = 'Department Transfer';
                    else if (type === 'Other') type = 'Other Reasons';
                    acc[type] = (acc[type] || 0) + 1;
                    return acc;
                  }, {} as Record<string, number>);

                  return Object.entries(transferTypes).map(([type, count]: [string, number]) => (
                    <div key={type} className="text-center p-3 bg-muted/50 rounded-lg border">
                      <div className="text-lg font-bold text-primary">{count}</div>
                      <div className="text-xs text-muted-foreground">{type}</div>
                    </div>
                  ));
                })()}
              </div>
            </div>

            {/* Transfer Timeline */}
            <div>
              <h4 className="text-sm font-medium mb-4">Recent Transfers</h4>
              <div className="space-y-3 max-h-96 overflow-y-auto">
                {(() => {
                  const startIndex = (transferPage - 1) * itemsPerPage;
                  const endIndex = startIndex + itemsPerPage;
                  const paginatedTransfers = filteredTransferData.slice(startIndex, endIndex);

                  return paginatedTransfers.map((msg, index) => {
                    const assignedFrom = agents.find(agent => agent.id?.toString() === msg.metadata?.from_agent_id?.toString());
                    const fromDept = departments.find(dept => dept.id?.toString() === msg.metadata?.from_dept_id?.toString());
                    const toDept = departments.find(dept => dept.id?.toString() === msg.metadata?.to_dept_id?.toString());
                    const conversation = conversations.find(conv => conv.id?.toString() === msg.conversation_id?.toString());
                    const customerInfo = conversation?.customerName || conversation?.phone || `Conv: ${msg.conversation_id}`;

                    return (
                      <div
                        key={msg.id || index}
                        className="flex items-start gap-3 p-3 bg-muted/30 rounded-lg"
                      >
                        <div className={`w-2 h-2 rounded-full mt-2 ${
                          msg.send_status === 'sent' ? 'bg-green-500' : 'bg-orange-500'
                        }`} />
                        <div className="flex-1">
                          <p className="text-sm text-foreground">
                            {msg.metadata?.reason === 'Dummy Department'
                              ? `${fromDept?.name || 'Unknown Dept'} → ${toDept?.name || 'Unknown Dept'}`
                              : `Transfer: ${assignedFrom?.name || 'Unknown Agent'} from ${fromDept?.name || 'Unknown Dept'} → ${toDept?.name || 'Unknown Dept'}`
                            }
                          </p>
                          {msg.body && (
                            <p className="text-sm text-muted-foreground mt-1 italic">
                              "{msg.body}"
                            </p>
                          )}
                          <div className="flex items-center gap-2 mt-1">
                            <Badge variant="default" className="text-xs">
                              {customerInfo}
                            </Badge>
                            {msg.metadata?.reason !== 'Dummy Department' && assignedFrom && (
                              <Badge variant="outline" className="text-xs">
                                Agent: {assignedFrom.name}
                              </Badge>
                            )}
                            <Badge variant="secondary" className="text-xs">
                              Reason: {msg.metadata?.reason || 'Unknown'}
                            </Badge>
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
              {/* Transfer Pagination */}
              {filteredTransferData.length > itemsPerPage && (
                <Pagination className="mt-4">
                  <PaginationContent>
                    <PaginationItem>
                      <PaginationPrevious
                        onClick={() => setTransferPage(Math.max(1, transferPage - 1))}
                        className={transferPage === 1 ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
                      />
                    </PaginationItem>
                    <PaginationItem>
                      <span className="text-sm text-muted-foreground px-3">
                        Page {transferPage} of {Math.ceil(filteredTransferData.length / itemsPerPage)}
                      </span>
                    </PaginationItem>
                    <PaginationItem>
                      <PaginationNext
                        onClick={() => setTransferPage(Math.min(Math.ceil(filteredTransferData.length / itemsPerPage), transferPage + 1))}
                        className={transferPage === Math.ceil(filteredTransferData.length / itemsPerPage) ? 'pointer-events-none opacity-50' : 'cursor-pointer'}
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

export default TransferTab;