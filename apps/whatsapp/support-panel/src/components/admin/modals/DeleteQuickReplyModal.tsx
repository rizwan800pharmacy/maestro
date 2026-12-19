import { tr } from '@/contexts/LanguageContext';
import React from 'react';

interface DeleteQuickReplyModalProps {
  isOpen: boolean;
  onClose: () => void;
  onConfirm: () => void;
  reply: {
    title: string;
    content: string;
    department_id: number | null;
  } | null;
  departments: any[];
}

function DeleteQuickReplyModal({ isOpen, onClose, onConfirm, reply, departments }: DeleteQuickReplyModalProps) {
  if (!isOpen || !reply) return null;

  return (
    <div className="fixed inset-0 bg-black/60 dark:bg-black/80 flex items-center justify-center z-50 p-4">
      <div className="bg-white dark:bg-gray-900 rounded-lg shadow-xl max-w-md w-full max-h-[85vh] overflow-y-auto border border-gray-200 dark:border-gray-700">
        <div className="p-6">
          <div className="flex items-center space-x-3 mb-4">
            <div className="w-12 h-12 bg-red-100 dark:bg-red-900/40 rounded-full flex items-center justify-center">
              <svg className="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
            </div>
            <div>
              <h3 className="text-lg font-semibold text-gray-900 dark:text-white">{tr("Delete Quick Reply")}</h3>
              <p className="text-sm text-gray-600 dark:text-gray-400">Are you sure you want to delete this quick reply?</p>
            </div>
          </div>

          <div className="bg-red-50 dark:bg-red-900/20 rounded-lg p-4 mb-4 border border-red-100 dark:border-red-900/40">
            <p className="text-sm font-medium text-red-900 dark:text-red-100 mb-2">
              {reply.title}
            </p>
            <p className="text-sm text-red-700 dark:text-red-300 mb-2">
              {reply.content}
            </p>
            <div className="flex items-center space-x-2">
              <span className="text-xs text-red-600 dark:text-red-400">{tr("Department:")}</span>
              <span className={`text-xs px-2 py-1 rounded ${
                reply.department_id ?
                  'bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300' :
                  'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300'
              }`}>
                {reply.department_id ?
                  departments.find((d: any) => d.id === reply.department_id)?.name :
                  'Global'
                }
              </span>
            </div>
          </div>

          <div className="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-3 mb-4 border border-yellow-100 dark:border-yellow-900/40">
            <p className="text-sm text-yellow-800 dark:text-yellow-300">
              ⚠️ This action cannot be undone. The quick reply will be permanently deleted.
            </p>
          </div>

          <div className="flex items-center justify-end space-x-3">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            <button
              onClick={onConfirm}
              className="px-4 py-2 text-sm bg-red-600 dark:bg-red-600 text-white rounded-md hover:bg-red-700 dark:hover:bg-red-500 transition-colors duration-200 flex items-center space-x-2"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
              </svg>
              <span>{tr("Delete Quick Reply")}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default DeleteQuickReplyModal;