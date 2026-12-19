import { tr } from '@/contexts/LanguageContext';
import React from 'react';

interface DeleteAgentModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  agent: {
    name: string;
    email: string;
    department_id: number | null;
    is_admin: number;
  } | null;
  departments: any[];
}

function DeleteAgentModal({ isOpen, onClose, onConfirm, agent, departments }: DeleteAgentModalProps) {
  if (!isOpen || !agent) return null;

  return (
    <div className="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
      <div className="bg-white rounded-lg shadow-xl max-w-md w-full max-h-[85vh] overflow-y-auto">
        <div className="p-6">
          <div className="flex items-center space-x-3 mb-4">
            <div className="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
              <svg className="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </div>
            <div>
              <h3 className="text-lg font-semibold text-gray-900">{tr("Delete Agent")}</h3>
              <p className="text-sm text-gray-600">Are you sure you want to delete this agent?</p>
            </div>
          </div>

          <div className="bg-red-50 rounded-lg p-4 mb-4">
            <p className="text-sm font-medium text-red-900 mb-2">
              {agent.name}
            </p>
            <p className="text-sm text-red-700 mb-2">
              {agent.email}
            </p>
            <div className="flex items-center space-x-4 text-xs text-red-600">
              <span>{tr("Department:")} {agent.department_id ? departments.find((d: any) => d.id === agent.department_id)?.name : 'None'}</span>
              <span>Admin: {agent.is_admin ? 'Yes' : 'No'}</span>
            </div>
          </div>

          <div className="bg-yellow-50 rounded-lg p-3 mb-4">
            <p className="text-sm text-yellow-800">
              ⚠️ This action cannot be undone. All associated conversations and data may be affected.
            </p>
          </div>

          <div className="flex items-center justify-end space-x-3">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            <button
              onClick={onConfirm}
              className="px-4 py-2 text-sm bg-red-600 text-white rounded-md hover:bg-red-700 transition-colors duration-200 flex items-center space-x-2"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
              <span>{tr("Delete Agent")}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default DeleteAgentModal;