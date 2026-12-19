import React from 'react';
import { Clock as ClockIcon } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';

interface Analytics {
  agentsOnline: number;
  agentsBusy: number;
  agentsAway: number;
  agentsOffline: number;
  agentWorkload: Array<{
    id: string;
    name: string;
    totalConversations: number;
    activeConversations: number;
    resolvedConversations: number;
    timeouts: number;
    performanceRate: number;
    timeoutPercentage: number;
    status: string;
  }>;
  filteredAgentAnalytics: Array<{
    avg_first_response_seconds: number;
    avg_resolution_seconds: number;
  }>;
}

interface AgentsTabProps {
  analytics: Analytics;
  agentAnalytics: any;
}

const AgentsTab: React.FC<AgentsTabProps> = ({ analytics, agentAnalytics }) => {
  return (
    <div className="space-y-6">
      {/* Agent Status Overview */}
      <Card>
        <CardHeader>
          <CardTitle>Agent Status Distribution</CardTitle>
          <CardDescription>Current status of all agents</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div className="text-center">
              <div className="text-2xl font-bold text-green-600">{analytics.agentsOnline}</div>
              <div className="text-sm text-muted-foreground">Online</div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-orange-600">{analytics.agentsBusy}</div>
              <div className="text-sm text-muted-foreground">Busy</div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-yellow-600">{analytics.agentsAway}</div>
              <div className="text-sm text-muted-foreground">Away</div>
            </div>
            <div className="text-center">
              <div className="text-2xl font-bold text-gray-600">{analytics.agentsOffline}</div>
              <div className="text-sm text-muted-foreground">Offline</div>
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Top Performers */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            🏆 Top Performers
          </CardTitle>
          <CardDescription>Agents with highest performance rates</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {analytics.agentWorkload
              .filter(agent => agent.resolvedConversations + agent.timeouts > 0) // Only agents with handled conversations
              .sort((a, b) => b.performanceRate - a.performanceRate)
              .slice(0, 3)
              .map((agent, index) => (
                <div key={agent.name} className="flex items-center gap-3 p-3 bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200 rounded-lg">
                  <div className="flex items-center justify-center w-8 h-8 bg-yellow-500 text-white rounded-full font-bold text-sm">
                    {index + 1}
                  </div>
                  <div className="flex-1">
                    <p className="font-semibold text-sm">{agent.name}</p>
                    <p className="text-xs text-muted-foreground">
                      {agent.performanceRate}% performance • {agent.resolvedConversations} resolved
                    </p>
                  </div>
                  <div className="text-right">
                    <div className="text-lg">🏆</div>
                  </div>
                </div>
              ))}
          </div>
        </CardContent>
      </Card>

      {/* Overall Agent Performance */}
      {analytics.filteredAgentAnalytics.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <ClockIcon className="w-5 h-5" />
              Overall Agent Performance
            </CardTitle>
            <CardDescription>Average response and resolution times across all agents</CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-2 gap-4">
              <div className="text-center">
                <div className="text-2xl font-bold text-purple-600">
                  {(analytics.filteredAgentAnalytics.reduce((sum, a) => sum + Math.abs(a.avg_first_response_seconds), 0) / analytics.filteredAgentAnalytics.length / 60).toFixed(1)}
                </div>
                <div className="text-sm text-muted-foreground">Avg Response (min)</div>
              </div>
              <div className="text-center">
                <div className="text-2xl font-bold text-indigo-600">
                  {(analytics.filteredAgentAnalytics.reduce((sum, a) => sum + Math.abs(a.avg_resolution_seconds), 0) / analytics.filteredAgentAnalytics.length / 60).toFixed(1)}
                </div>
                <div className="text-sm text-muted-foreground">Avg Resolution (min)</div>
              </div>
            </div>
          </CardContent>
        </Card>
      )}

      {/* Agent Workload */}
      <Card>
        <CardHeader>
          <CardTitle>Agent Workload</CardTitle>
          <CardDescription>Active and resolved conversations per agent</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead>
                <tr className="border-b">
                  <th className="text-left py-2 px-2">Agent</th>
                  <th className="text-center py-2 px-2">Status</th>
                  <th className="text-center py-2 px-2">Active</th>
                  <th className="text-center py-2 px-2">Resolved</th>
                  <th className="text-center py-2 px-2">Timeouts</th>
                  <th className="text-center py-2 px-2">Avg Response (min)</th>
                  <th className="text-center py-2 px-2">Avg Resolution (min)</th>
                  <th className="text-center py-2 px-2">Performance Rate</th>
                  <th className="text-center py-2 px-2">Timeout %</th>
                  <th className="text-center py-2 px-2">Total</th>
                </tr>
              </thead>
              <tbody>
                {analytics.agentWorkload.map((agent, index) => {
                  // Find matching agent analytics data
                  const agentAnalyticsData = agentAnalytics?.data?.agents?.find(
                    (a) => a.agent_id?.toString() === agent.id?.toString()
                  );

                  // Convert seconds to minutes and ensure positive values
                  const avgResponseMinutes = agentAnalyticsData ?
                    Math.abs(agentAnalyticsData.avg_first_response_seconds) / 60 : 0;
                  const avgResolutionMinutes = agentAnalyticsData ?
                    Math.abs(agentAnalyticsData.avg_resolution_seconds) / 60 : 0;

                  return (
                    <tr key={index} className="border-b border-gray-100">
                      <td className="py-3 px-2">
                        <div className="flex items-center gap-3">
                          <Avatar className="w-8 h-8">
                            <AvatarFallback className="text-xs">
                              {agent.name.split(' ').map(n => n[0]).join('').toUpperCase()}
                            </AvatarFallback>
                          </Avatar>
                          <span className="text-sm font-medium">{agent.name}</span>
                        </div>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <Badge
                          variant="secondary"
                          className={`text-xs ${
                            agent.status === 'online' ? 'bg-green-100 text-green-700' :
                            agent.status === 'busy' ? 'bg-orange-100 text-orange-700' :
                            agent.status === 'away' ? 'bg-yellow-100 text-yellow-700' :
                            'bg-gray-100 text-gray-700'
                          }`}
                        >
                          {agent.status}
                        </Badge>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-blue-600">{agent.activeConversations}</span>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-green-600">{agent.resolvedConversations}</span>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-red-600">{agent.timeouts}</span>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-purple-600">
                          {avgResponseMinutes > 0 ? avgResponseMinutes.toFixed(1) : 'N/A'}
                        </span>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-indigo-600">
                          {avgResolutionMinutes > 0 ? avgResolutionMinutes.toFixed(1) : 'N/A'}
                        </span>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <div className="flex items-center justify-center gap-1">
                          <span className={`text-sm font-medium ${
                            agent.performanceRate >= 80 ? 'text-green-600' :
                            agent.performanceRate >= 60 ? 'text-yellow-600' :
                            'text-red-600'
                          }`}>
                            {agent.performanceRate}%
                          </span>
                          {agent.performanceRate >= 80 ? '✅' :
                           agent.performanceRate >= 60 ? '⚠️' :
                           '❌'}
                        </div>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <div className="flex items-center justify-center gap-1">
                          <span className={`text-sm font-medium ${
                            agent.timeoutPercentage <= 20 ? 'text-green-600' :
                            agent.timeoutPercentage <= 40 ? 'text-yellow-600' :
                            'text-red-600'
                          }`}>
                            {agent.timeoutPercentage}%
                          </span>
                          {agent.timeoutPercentage <= 20 ? '✅' :
                           agent.timeoutPercentage <= 40 ? '⚠️' :
                           '❌'}
                        </div>
                      </td>
                      <td className="py-3 px-2 text-center">
                        <span className="text-sm font-medium text-gray-600">{agent.totalConversations}</span>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </CardContent>
      </Card>
    </div>
  );
};

export default AgentsTab;