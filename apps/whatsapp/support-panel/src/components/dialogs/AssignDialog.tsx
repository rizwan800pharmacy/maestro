import { tr } from '@/contexts/LanguageContext';
import React, { useState } from 'react';
import { useEffect } from 'react';
import { useAppDispatch, useAppSelector } from '@/redux/hooks';
import { fetchAllAgents } from '@/redux/actions/agentActions';
import { fetchDepartments } from '@/redux/actions/departmentActions';
import { assignConversation } from '@/redux/actions/assignActions';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useAgent } from '@/hooks/useAgent';
import { useAuth } from '@/contexts/AuthContext';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Circle, User, ChevronLeft, ChevronRight } from 'lucide-react';
import { useToast } from '@/hooks/use-toast';

// Use real agents from Redux

const statusColors = {
  online: 'text-status-online',
  busy: 'text-status-busy',
  away: 'text-status-away',
  offline: 'text-red-500'
};

interface AssignDialogProps {
  open: boolean;
  onClose: () => void;
  conversationId: number;
  departmentId?: number;
  customerName: string;
}

export const AssignDialog = ({ open, onClose, conversationId, departmentId, customerName }: AssignDialogProps) => {
   const dispatch = useAppDispatch();
   const agents = useAppSelector(state => state.agents.agents);
   const departments = useAppSelector(state => state.departments.departments);
   const conversations = useAppSelector(state => state.conversations.conversations);
   const loading = useAppSelector(state => state.agents.loading);
   const [selectedAgent, setSelectedAgent] = useState<string>('');
   const [selectedDepartment, setSelectedDepartment] = useState<number | null>(departmentId || null);
   const [note, setNote] = useState('');
   const [assigning, setAssigning] = useState(false);
   const { toast } = useToast();
   const { addSystemMessage } = useChatRedux();
   const { getAgentById } = useAgent();
   const { user } = useAuth();

   useEffect(() => {
     if (open && departments.length === 0) {
       dispatch(fetchDepartments());
       // Agents are loaded globally in App.tsx
     }
   }, [open, dispatch, departments.length]);

   useEffect(() => {
     if (open) {
       // If conversation has no department, default to first department for assignment
       if (!departmentId || departmentId === null) {
         setSelectedDepartment(departments.length > 0 ? departments[0].id : null);
       } else {
         setSelectedDepartment(departmentId);
       }
     }
   }, [open, departmentId, departments]);

  // Find the current conversation
  const currentConversation = conversations.find(conv => conv.id === conversationId);

  // Filter agents: show all agents for admin, only online for non-admin, by selected department, exclude current user if already assigned
  const filteredAgents = agents.filter(agent => {
    // Exclude current user if already assigned to this conversation
    if (currentConversation && currentConversation.assigned_to === parseInt(agent.id)) {
      return false;
    }

    // If user is admin, show all agents from selected department (online and offline)
    if (user?.is_admin) {
      if (selectedDepartment) {
        return agent.department_id === selectedDepartment;
      }
      return false; // Don't show agents if no department is selected
    }

    // For non-admins, only show online agents from their department
    if (agent.status !== 'online') return false;
    if (selectedDepartment) {
      return agent.department_id === selectedDepartment;
    }
    return false;
  });

  // For assignment, only allow online agents
  const canAssignToAgent = (agent: typeof agents[0]) => agent.status === 'online';

  const handleAssign = async () => {
    if (!selectedAgent || assigning) return;
    setAssigning(true);
    try {
      await dispatch(assignConversation(conversationId, {
        user_id: selectedAgent,
        department_id: selectedDepartment || departmentId,
        notes: note,
      }));
      // Find agent name
      const agent = getAgentById(selectedAgent);
      const agentName = agent ? agent.name : 'Agent';
      // Optionally, get current user as assigner
      const assigner = (typeof window !== 'undefined' && window.localStorage) ? (JSON.parse(localStorage.getItem('user') || '{}').name || '') : '';
      // Compose system message
      let sysMsg = `Conversation assigned to ${agentName}`;
      if (assigner) sysMsg += ` by ${assigner}`;
      if (note) sysMsg += `. Note: ${note}`;
      addSystemMessage(sysMsg, 'assigned');
      toast({
        title: 'Conversation Assigned',
        description: 'Conversation successfully assigned to agent.',
        className: "bg-purple-50 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300 border-purple-200 dark:border-purple-700"
      });
      setSelectedAgent('');
      setSelectedDepartment(departmentId || null);
      setNote('');
      onClose();
    } catch (error) {
      toast({
        title: 'Assignment Failed',
        description: error?.message || 'Could not assign conversation.',
        variant: 'destructive',
      });
    } finally {
      setAssigning(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onClose}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <DialogTitle>Assign Conversation</DialogTitle>
          <DialogDescription>
            Assign the conversation with {customerName} to an agent
          </DialogDescription>
        </DialogHeader>
        
        <div className="space-y-4">
          {user?.is_admin && (
            <div>
              <Label className="text-sm font-medium">Select Department</Label>
              <div className="mt-2 flex items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => {
                    const currentIndex = departments.findIndex(d => d.id === selectedDepartment);
                    const prevIndex = currentIndex > 0 ? currentIndex - 1 : departments.length - 1;
                    setSelectedDepartment(departments[prevIndex]?.id || null);
                  }}
                  disabled={departments.length === 0}
                >
                  <ChevronLeft className="w-4 h-4" />
                </Button>
                <Select
                  value={selectedDepartment?.toString() || ''}
                  onValueChange={(value) => setSelectedDepartment(value ? parseInt(value) : null)}
                >
                  <SelectTrigger className="flex-1">
                    <SelectValue placeholder={tr("Select department")} />
                  </SelectTrigger>
                  <SelectContent>
                    {departments.map((dept) => (
                      <SelectItem key={dept.id} value={dept.id.toString()}>
                        {dept.name}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => {
                    const currentIndex = departments.findIndex(d => d.id === selectedDepartment);
                    const nextIndex = currentIndex < departments.length - 1 ? currentIndex + 1 : 0;
                    setSelectedDepartment(departments[nextIndex]?.id || null);
                  }}
                  disabled={departments.length === 0}
                >
                  <ChevronRight className="w-4 h-4" />
                </Button>
              </div>
            </div>
          )}

          <div>
            <Label className="text-sm font-medium">Select Agent</Label>
            <div className="mt-2 space-y-2 lg:max-h-none max-h-[250px] overflow-y-auto scrollbar-hide lg:scrollbar-default lg:overflow-visible">
              {loading ? (
                <div className="text-xs text-muted-foreground p-2">Loading agents...</div>
              ) : filteredAgents.length === 0 ? (
                <div className="text-xs text-muted-foreground p-2">No agents available for assignment.</div>
              ) : filteredAgents.map((agent) => (
                <div
                  key={agent.id}
                  className={`flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-colors ${
                    selectedAgent === agent.id.toString()
                      ? 'border-primary bg-primary/5'
                      : canAssignToAgent(agent)
                      ? 'border-border hover:bg-accent/50'
                      : 'border-border opacity-50 cursor-not-allowed'
                  }`}
                  onClick={() => canAssignToAgent(agent) && setSelectedAgent(agent.id.toString())}
                >
                  <Avatar className="w-8 h-8">
                    <AvatarFallback className="bg-primary/10 text-primary text-xs">
                      {agent.avatar}
                    </AvatarFallback>
                  </Avatar>

                  <div className="flex items-center justify-between w-full min-w-0">
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-2">
                        <span className="font-medium text-sm truncate">{agent.name}</span>
                        <Circle className={`w-2 h-2 flex-shrink-0 fill-current ${statusColors[agent.status as keyof typeof statusColors]}`} />
                      </div>
                      <p className="text-xs text-muted-foreground truncate">
                        {agent.workload} active conversations
                      </p>
                    </div>

                    <Badge
                      variant="outline"
                      className={`text-xs flex-shrink-0 ml-2 ${
                        agent.status === 'online'
                          ? 'border-green-500 text-green-700 dark:text-green-400 dark:border-green-500/50 dark:bg-green-950/30'
                          : agent.status === 'offline'
                          ? 'border-red-500 text-red-700 dark:text-red-400 dark:border-red-500/50 dark:bg-red-950/30'
                          : 'border-gray-500 text-gray-700 dark:text-gray-400 dark:border-gray-500/50 dark:bg-gray-800/50'
                      }`}
                    >
                      {agent.status}
                    </Badge>
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div>
            <Label htmlFor="assignment-note" className="text-sm font-medium">
              Assignment Note (Optional)
            </Label>
            <Textarea
              id="assignment-note"
              placeholder="Add a note for the assigned agent..."
              value={note}
              onChange={(e) => setNote(e.target.value)}
              className="mt-2"
              rows={3}
            />
          </div>
        </div>

        <DialogFooter className="flex-row gap-2">
          <Button variant="outline" onClick={(e) => { e.stopPropagation(); onClose(); }}>
            {tr("Cancel")}
          </Button>
          <Button
            onClick={handleAssign}
            disabled={!selectedAgent || assigning || (user?.is_admin && !selectedDepartment)}
            className={`bg-primary hover:bg-primary-dark ${assigning ? 'opacity-50 cursor-not-allowed' : ''}`}
          >
            {assigning ? 'Assigning...' : 'Assign Conversation'}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};
