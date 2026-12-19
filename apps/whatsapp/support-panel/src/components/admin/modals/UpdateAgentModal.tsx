import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

interface UpdateAgentModalProps {
  isOpen: boolean;
  onClose: () => void;
  formData: {
    name: string;
    email: string;
    password: string;
    department_id: string;
    capacity_limit: number;
    speaks_arabic: boolean;
    personal_number: boolean;
    mobile_number: string;
    is_admin: boolean;
    avatar_file: File | null;
  };
  setFormData: React.Dispatch<React.SetStateAction<{
    name: string;
    email: string;
    password: string;
    department_id: string;
    capacity_limit: number;
    speaks_arabic: boolean;
    personal_number: boolean;
    mobile_number: string;
    is_admin: boolean;
    avatar_file: File | null;
  }>>;
  departments: any[];
  canUsePersonalNumberBridge: boolean;
  onSubmit: () => void;
}

function UpdateAgentModal({ isOpen, onClose, formData, setFormData, departments, canUsePersonalNumberBridge, onSubmit }: UpdateAgentModalProps) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black/60 flex items-center justify-center z-50">
      <div className="bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
        <div className="p-6">
          <div className="flex items-center space-x-3 mb-4">
            <div className="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
              <svg className="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
            </div>
            <div>
              <h3 className="text-lg font-semibold text-gray-900">{tr("Update Agent")}</h3>
              <p className="text-sm text-gray-600">{tr("Modify agent information")}</p>
            </div>
          </div>

          <div className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Name *")}
              </label>
              <Input
                placeholder={tr("Enter agent name")}
                value={formData.name}
                onChange={(e) => setFormData({...formData, name: e.target.value})}
                className="w-full"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Email *")}
              </label>
              <Input
                type="email"
                placeholder={tr("Enter agent email")}
                value={formData.email}
                onChange={(e) => setFormData({...formData, email: e.target.value})}
                className="w-full"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                New Password (leave empty to keep current)
              </label>
              <Input
                type="password"
                placeholder="Enter new password"
                value={formData.password}
                onChange={(e) => setFormData({...formData, password: e.target.value})}
                className="w-full"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Agent DP (optional)")}
              </label>
              <Input
                type="file"
                accept="image/*"
                onChange={(e) => setFormData({...formData, avatar_file: e.target.files?.[0] || null})}
                className="w-full"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Department")}
              </label>
              <Select value={formData.department_id || "none"} onValueChange={(value) => setFormData({...formData, department_id: value === "none" ? "" : value})}>
                <SelectTrigger>
                  <SelectValue placeholder={tr("Select department")} />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="none">{tr("No department")}</SelectItem>
                  {departments.map((dept: any) => (
                    <SelectItem key={dept.id} value={dept.id.toString()}>{dept.name}</SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                {tr("Capacity Limit")}
              </label>
              <Input
                type="number"
                placeholder="Enter capacity limit"
                value={formData.capacity_limit}
                onChange={(e) => setFormData({...formData, capacity_limit: parseInt(e.target.value) || 5})}
                className="w-full"
                min="1"
              />
            </div>

            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" checked={formData.speaks_arabic} onChange={(e) => setFormData({ ...formData, speaks_arabic: e.target.checked })} />
              {tr("Speaks Arabic")}
            </label>

            {canUsePersonalNumberBridge && (
              <>
                <div className="flex items-center justify-between rounded-md border border-slate-200 px-3 py-2">
                  <label htmlFor="update_agent_personal_number" className="text-sm font-medium text-gray-700">
                    {tr("Personal Number Agent")}
                  </label>
                  <input
                    id="update_agent_personal_number"
                    type="checkbox"
                    checked={formData.personal_number}
                    onChange={(e) => setFormData({
                      ...formData,
                      personal_number: e.target.checked,
                      mobile_number: e.target.checked ? formData.mobile_number : ''
                    })}
                    className="h-4 w-4 rounded border-gray-300"
                  />
                </div>

                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    {tr("Mobile Number")} {formData.personal_number ? '*' : '(optional)'}
                  </label>
                  <Input
                    placeholder="+9715XXXXXXXX"
                    value={formData.mobile_number}
                    onChange={(e) => setFormData({...formData, mobile_number: e.target.value})}
                    className="w-full"
                    disabled={!formData.personal_number}
                  />
                  {formData.personal_number && (
                    <p className="mt-1 text-xs text-slate-500">{tr("Use E.164 format (example: +9715XXXXXXXX)")}</p>
                  )}
                </div>
              </>
            )}

             <div className="flex items-center space-x-2">
              <input
                type="checkbox"
                id="update_agent_is_admin"
                checked={formData.is_admin}
                onChange={(e) => setFormData({...formData, is_admin: e.target.checked})}
                className="rounded border-gray-300 hidden"
              />
              <label htmlFor="update_agent_is_admin" className="text-sm text-gray-700 hidden">
                {tr("Admin privileges")}
              </label>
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
              disabled={!formData.name.trim() || !formData.email.trim() || (canUsePersonalNumberBridge && formData.personal_number && !formData.mobile_number.trim())}
              className="px-4 py-2 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed transition-colors duration-200 flex items-center space-x-2"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
              <span>{tr("Update Agent")}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default UpdateAgentModal;
