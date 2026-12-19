import React from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';

interface Analytics {
  statusCounts: Record<string, number>;
  departmentCounts: Record<string, number>;
  recentActivity: Array<{
    action: string;
    agent: string;
    department: string;
    time: string;
    status: string;
  }>;
}

interface OverviewTabProps {
  analytics: Analytics;
  selectedDepartment: string;
  conversations: any[];
}

const OverviewTab: React.FC<OverviewTabProps> = ({ analytics, selectedDepartment, conversations }) => {
  // Status labels for better display
  const statusLabels: Record<string, string> = {
    'open': 'Open',
    'assigned': 'Assigned',
    'awaiting': 'Awaiting Reply',
    'onhold': 'On Hold',
    'awaiting-dept': 'No Dept',
    'resolved': 'Resolved'
  };

  return (
    <div className="space-y-6">
      {/* Conversation Status Breakdown */}
      <Card>
        <CardHeader>
          <CardTitle>Conversation Status Overview</CardTitle>
          <CardDescription>Current status of all conversations</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 place-items-center">
            {Object.entries(analytics.statusCounts).map(([status, count]) => (
              <div key={status} className="text-center">
                <div className="text-2xl font-bold text-primary">{count}</div>
                <div className="text-sm text-muted-foreground">{statusLabels[status] || status}</div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>

      {/* Department Distribution - only show when all departments selected */}
      {selectedDepartment === 'all' && (
        <Card>
          <CardHeader>
            <CardTitle>Department Distribution</CardTitle>
            <CardDescription>Conversations by department</CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-4">
              {Object.entries(analytics.departmentCounts).map(([dept, count]) => (
                <div key={dept} className="flex items-center justify-between">
                  <span className="text-sm font-medium">{dept}</span>
                  <div className="flex items-center gap-2">
                    <div className="w-24 bg-muted rounded-full h-2">
                      <div
                        className="bg-primary h-2 rounded-full"
                        style={{ width: `${(count / conversations.length) * 100}%` }}
                      />
                    </div>
                    <span className="text-sm text-muted-foreground w-8">{count}</span>
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      )}

      {/* Recent Activity */}
      <Card>
        <CardHeader>
          <CardTitle>Recent Activity</CardTitle>
          <CardDescription>Latest conversation updates</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-4">
            {analytics.recentActivity.slice(0, 8).map((activity, index) => (
              <div key={index} className="flex items-start gap-3">
                <div className={`w-2 h-2 rounded-full mt-2 ${
                  activity.status === 'resolve' || activity.status === 'resolved'
                    ? 'bg-green-500'
                    : 'bg-blue-500'
                }`} />
                <div className="flex-1">
                  <p className="text-sm text-foreground">{activity.action}</p>
                  <div className="flex items-center gap-2 mt-1">
                    <Badge variant="outline" className="text-xs">
                      {activity.agent}
                    </Badge>
                    <Badge variant="secondary" className="text-xs">
                      {activity.department}
                    </Badge>
                  </div>
                  <p className="text-xs text-muted-foreground mt-1">{activity.time}</p>
                </div>
              </div>
            ))}
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export default OverviewTab;