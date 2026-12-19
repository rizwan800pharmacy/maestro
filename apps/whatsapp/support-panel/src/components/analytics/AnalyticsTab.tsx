import React from 'react';
import { PieChart, BarChart3, TrendingUp, Activity, CheckCircle, Users } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, BarChart, Bar, PieChart as RechartsPieChart, Cell, Pie } from 'recharts';

interface Analytics {
  statusCounts: Record<string, number>;
  totalConversations: number;
  activeConversations: number;
  resolvedConversations: number;
  agentsOnline: number;
  agentWorkload: Array<{
    name: string;
    activeConversations: number;
    resolvedConversations: number;
  }>;
  weeklyStats: Array<{
    day: string;
    handled: number;
    resolved: number;
    assigned: number;
    transferred: number;
  }>;
  monthlyStats: Array<{
    month: string;
    handled: number;
    resolved: number;
    assigned: number;
    transferred: number;
  }>;
}

interface AnalyticsTabProps {
  analytics: Analytics;
}

const AnalyticsTab: React.FC<AnalyticsTabProps> = ({ analytics }) => {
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
      {/* Conversation Status Distribution */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <PieChart className="w-5 h-5" />
            Conversation Status Distribution
          </CardTitle>
          <CardDescription>Breakdown of conversation statuses</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-4">
            {/* Status Summary Cards */}
            <div className="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
              {Object.entries(analytics.statusCounts)
                .filter(([status, count]) => count > 0)
                .map(([status, count]) => {
                  const percentage = analytics.totalConversations > 0 ? ((count / analytics.totalConversations) * 100) : 0;
                  return (
                    <div key={status} className="text-center p-3 bg-muted/50 rounded-lg border">
                      <div className="text-lg font-bold text-primary">{count}</div>
                      <div className="text-xs text-muted-foreground">{statusLabels[status] || status}</div>
                      <div className="text-xs font-medium text-primary">{percentage.toFixed(1)}%</div>
                    </div>
                  );
                })}
            </div>

            {/* Bar Chart for Visual Comparison */}
            <ResponsiveContainer width="100%" height={250}>
              <BarChart data={Object.entries(analytics.statusCounts)
                .filter(([status, count]) => count > 0)
                .map(([status, count]) => ({
                  status: statusLabels[status] || status,
                  count: count,
                  percentage: analytics.totalConversations > 0 ? ((count / analytics.totalConversations) * 100) : 0
                }))
                .sort((a, b) => b.count - a.count) // Sort by count descending
              }>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis
                  dataKey="status"
                  angle={-45}
                  textAnchor="end"
                  height={80}
                  fontSize={11}
                />
                <YAxis />
                <Tooltip
                  formatter={(value, name) => [`${value} conversations`, 'Count']}
                  labelFormatter={(label) => `${label}`}
                />
                <Bar dataKey="count" fill="#8884d8" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </CardContent>
      </Card>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Agent Workload Chart */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <BarChart3 className="w-5 h-5" />
              Agent Workload
            </CardTitle>
            <CardDescription>Conversations per agent</CardDescription>
          </CardHeader>
          <CardContent>
            <ResponsiveContainer width="100%" height={250}>
              <BarChart data={analytics.agentWorkload}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis
                  dataKey="name"
                  tickFormatter={(name) => name.split(' ')[0]}
                  angle={-45}
                  textAnchor="end"
                  height={80}
                />
                <YAxis />
                <Tooltip />
                <Bar dataKey="activeConversations" fill="#8884d8" name="Active" />
                <Bar dataKey="resolvedConversations" fill="#82ca9d" name="Resolved" />
              </BarChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>

        {/* Weekly Performance */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <PieChart className="w-5 h-5" />
              Weekly Performance
            </CardTitle>
            <CardDescription>Conversation handling this week</CardDescription>
          </CardHeader>
          <CardContent>
            <ResponsiveContainer width="100%" height={250}>
              <BarChart data={analytics.weeklyStats}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="day" />
                <YAxis />
                <Tooltip />
                <Bar dataKey="handled" fill="#8884d8" name="Handled" />
                <Bar dataKey="resolved" fill="#82ca9d" name="Resolved" />
                <Bar dataKey="assigned" fill="#ff7c7c" name="Assigned" />
                <Bar dataKey="transferred" fill="#ffc658" name="Transferred" />
              </BarChart>
            </ResponsiveContainer>
          </CardContent>
        </Card>
      </div>

      {/* Monthly Performance Trends */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <TrendingUp className="w-5 h-5" />
            Monthly Performance Trends
          </CardTitle>
          <CardDescription>Conversation volume and resolution trends over the last 12 months</CardDescription>
        </CardHeader>
        <CardContent>
          <ResponsiveContainer width="100%" height={300}>
            <LineChart data={analytics.monthlyStats}>
              <CartesianGrid strokeDasharray="3 3" />
              <XAxis dataKey="month" />
              <YAxis />
              <Tooltip />
              <Line type="monotone" dataKey="handled" stroke="#8884d8" strokeWidth={2} name="Total Handled" />
              <Line type="monotone" dataKey="resolved" stroke="#82ca9d" strokeWidth={2} name="Resolved" />
              <Line type="monotone" dataKey="assigned" stroke="#ff7c7c" strokeWidth={2} name="Assigned" />
              <Line type="monotone" dataKey="transferred" stroke="#ffc658" strokeWidth={2} name="Transferred" />
            </LineChart>
          </ResponsiveContainer>
        </CardContent>
      </Card>

      {/* System Insights */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Activity className="w-5 h-5" />
            System Insights
          </CardTitle>
          <CardDescription>Key metrics and recommendations</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="space-y-4">
            <div className="flex items-start gap-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
              <Activity className="w-5 h-5 text-blue-600 mt-0.5" />
              <div>
                <h4 className="text-sm font-medium text-blue-800">Active Conversations</h4>
                <p className="text-sm text-blue-700">
                  {analytics.activeConversations} conversations are currently active.
                  {analytics.activeConversations > analytics.totalConversations * 0.7
                    ? " High activity - consider adding more agents."
                    : " Activity levels are manageable."
                  }
                </p>
              </div>
            </div>

            <div className="flex items-start gap-3 p-3 bg-green-50 border border-green-200 rounded-lg">
              <CheckCircle className="w-5 h-5 text-green-600 mt-0.5" />
              <div>
                <h4 className="text-sm font-medium text-green-800">Resolution Rate</h4>
                <p className="text-sm text-green-700">
                  {analytics.totalConversations > 0
                    ? `${((analytics.resolvedConversations / analytics.totalConversations) * 100).toFixed(1)}% resolution rate.`
                    : "No conversations to analyze yet."
                  }
                </p>
              </div>
            </div>

            <div className="flex items-start gap-3 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
              <Users className="w-5 h-5 text-yellow-600 mt-0.5" />
              <div>
                <h4 className="text-sm font-medium text-yellow-800">Agent Availability</h4>
                <p className="text-sm text-yellow-700">
                  {analytics.agentsOnline} of {analytics.agentWorkload.length} agents are online.
                  {analytics.agentsOnline < analytics.agentWorkload.length * 0.5
                    ? " Consider improving agent availability."
                    : " Good agent coverage maintained."
                  }
                </p>
              </div>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export default AnalyticsTab;