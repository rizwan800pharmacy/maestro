import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

interface UpdateDepartmentModalProps {
  isOpen: boolean;
  onClose: () => void;
  formData: {
    name: string;
    description: string;
    is_active: boolean;
    logisti_ai_agent_id: string;
    logisti_workflow_slug: string;
    timezone: string;
    working_hours: Record<string, Array<{ start: string; end: string }>>;
  };
  setFormData: React.Dispatch<React.SetStateAction<UpdateDepartmentModalProps['formData']>>;
  onSubmit: () => void;
  logistiAgents?: any[];
  logistiWorkflows?: any[];
}

function UpdateDepartmentModal({ isOpen, onClose, formData, setFormData, onSubmit, logistiAgents = [], logistiWorkflows = [] }: UpdateDepartmentModalProps) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-[100] flex min-h-screen items-center justify-center bg-slate-950/60 p-4 md:p-6">
      <div role="dialog" aria-modal="true" aria-labelledby="update-department-title" className="flex max-h-[calc(100vh-2rem)] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div className="flex min-h-0 flex-1 flex-col p-6 md:p-8">
          <div className="flex items-center space-x-3 mb-4">
            <div className="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
              <svg className="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
            </div>
            <div>
              <h3 id="update-department-title" className="text-lg font-semibold text-gray-900">{tr("Update Department")}</h3>
              <p className="text-sm text-gray-600">Modify department information</p>
            </div>
          </div>

          <div className="min-h-0 flex-1 overflow-y-auto space-y-4 pr-1">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Department Name *")}
              </label>
              <Input
                placeholder="Enter department name"
                value={formData.name}
                onChange={(e) => setFormData({...formData, name: e.target.value})}
                className="w-full"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Description")}
              </label>
              <Textarea
                placeholder="Enter department description"
                value={formData.description}
                onChange={(e) => setFormData({...formData, description: e.target.value})}
                className="w-full"
                rows={3}
              />
            </div>

            <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                <div><label className="block text-sm font-medium text-gray-700">{tr("Department hours")}</label><p className="text-xs text-gray-500">Set the days and times when this department accepts WhatsApp conversations. Use “Day off” for closed days.</p></div>
                <select value={formData.timezone} onChange={(e) => setFormData({...formData, timezone: e.target.value})} className="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"><option value="Asia/Dubai">Dubai (UTC+4)</option><option value="Asia/Riyadh">Riyadh (UTC+3)</option><option value="Europe/London">London</option><option value="UTC">UTC</option></select>
              </div>
              <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                {[['mon','Monday'],['tue','Tuesday'],['wed','Wednesday'],['thu','Thursday'],['fri','Friday'],['sat','Saturday'],['sun','Sunday']].map(([key, label]) => { const window = formData.working_hours[key]?.[0] || { start: '', end: '' }; const dayOff = !formData.working_hours[key]?.length; return <div key={key} className="flex flex-wrap items-center gap-2 rounded-lg bg-white px-3 py-2"><span className="w-20 text-xs font-medium text-slate-600">{label}</span><label className="flex items-center gap-1 text-xs text-slate-600"><input type="checkbox" checked={dayOff} onChange={(e) => setFormData({...formData, working_hours: {...formData.working_hours, [key]: e.target.checked ? [] : [{ start: '08:00', end: '17:00' }]}})} />{tr("Day off")}</label><input disabled={dayOff} aria-label={`${label} opening time`} type="time" value={window.start} onChange={(e) => setFormData({...formData, working_hours: {...formData.working_hours, [key]: [{...window, start: e.target.value}]}})} className="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-xs disabled:bg-slate-100"/><span className="text-xs text-slate-400">to</span><input disabled={dayOff} aria-label={`${label} closing time`} type="time" value={window.end} onChange={(e) => setFormData({...formData, working_hours: {...formData.working_hours, [key]: [{...window, end: e.target.value}]}})} className="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-xs disabled:bg-slate-100"/></div>; })}
              </div>
            </div>

            <div className="flex items-center space-x-2">
              <input
                type="checkbox"
                id="update_is_active"
                checked={formData.is_active}
                onChange={(e) => setFormData({...formData, is_active: e.target.checked})}
                className="rounded border-gray-300"
              />
              <label htmlFor="update_is_active" className="text-sm text-gray-700">
                {tr("Active")}
              </label>
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Maestro AI agent (optional)</label>
              <select value={formData.logisti_ai_agent_id} onChange={(e) => setFormData({...formData, logisti_ai_agent_id: e.target.value})} className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">{tr("No AI agent — human agents only")}</option>
                {logistiAgents.map((agent: any) => <option key={agent.id} value={agent.id}>{agent.name} · {(agent.departments || []).join(', ')}</option>)}
              </select>
              <p className="mt-1 text-xs text-gray-500">{tr("If no agent is selected, AI will not connect to this department.")}</p>
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Maestro workflow (optional)</label>
              <select value={formData.logisti_workflow_slug} onChange={(e) => setFormData({...formData, logisti_workflow_slug: e.target.value})} className="w-full rounded-md border border-gray-300 px-3 py-2 text-sm">
                <option value="">{tr("No workflow — manual routing only")}</option>
                {logistiWorkflows.map((workflow: any) => <option key={workflow.slug} value={workflow.slug}>{workflow.name}</option>)}
              </select>
              <p className="mt-1 text-xs text-gray-500">Choose the active Maestro workflow for this department.</p>
            </div>
          </div>

          <div className="flex items-center justify-end space-x-3 mt-6">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            <button
              onClick={onSubmit}
              disabled={!formData.name.trim()}
              className="px-4 py-2 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed transition-colors duration-200 flex items-center space-x-2"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
              <span>{tr("Update Department")}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default UpdateDepartmentModal;
