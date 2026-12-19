import { tr } from '@/contexts/LanguageContext';
import React from 'react';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

interface CreateQuickReplyModalProps {
  isOpen: boolean;
  onClose: () => void;
  form: {
    title: string;
    content: string;
    department_id: string;
  };
  setForm: React.Dispatch<React.SetStateAction<{
    title: string;
    content: string;
    department_id: string;
  }>>;
  departments: any[];
  onSubmit: () => void;
}

function CreateQuickReplyModal({ isOpen, onClose, form, setForm, departments, onSubmit }: CreateQuickReplyModalProps) {
  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black/60 dark:bg-black/80 flex items-center justify-center z-50">
      <div className="bg-white dark:bg-gray-900 rounded-lg shadow-xl max-w-md w-full mx-4 border border-gray-200 dark:border-gray-700">
        <div className="p-6">
          <div className="flex items-center space-x-3 mb-4">
            <div className="w-12 h-12 bg-green-100 dark:bg-green-900/40 rounded-full flex items-center justify-center">
              <svg className="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
              </svg>
            </div>
            <div>
              <h3 className="text-lg font-semibold text-gray-900 dark:text-white">{tr("Create Quick Reply")}</h3>
              <p className="text-sm text-gray-600 dark:text-gray-400">Add a new quick reply for agents</p>
            </div>
          </div>

          <div className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {tr("Title *")}
              </label>
              <Input
                placeholder="Enter quick reply title"
                value={form.title}
                onChange={(e) => setForm({...form, title: e.target.value})}
                className="w-full bg-white dark:bg-gray-800 text-gray-900 dark:text-white border-gray-200 dark:border-gray-700"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {tr("Content *")}
              </label>
              <Textarea
                placeholder="Enter quick reply content"
                value={form.content}
                onChange={(e) => setForm({...form, content: e.target.value})}
                className="w-full bg-white dark:bg-gray-800 text-gray-900 dark:text-white border-gray-200 dark:border-gray-700"
                rows={3}
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                {tr("Department")}
              </label>
              <Select value={form.department_id} onValueChange={(value) => setForm({...form, department_id: value})}>
                <SelectTrigger>
                  <SelectValue placeholder="Select department (optional)" />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="global">{tr("Global (all departments)")}</SelectItem>
                  {departments.map((dept: any) => (
                    <SelectItem key={dept.id} value={dept.id.toString()}>
                      {dept.name}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          </div>

          <div className="flex items-center justify-end space-x-3 mt-6">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            <button
              onClick={onSubmit}
              disabled={!form.title.trim() || !form.content.trim()}
              className="px-4 py-2 text-sm bg-green-600 dark:bg-green-600 text-white rounded-md hover:bg-green-700 dark:hover:bg-green-500 disabled:bg-gray-300 dark:disabled:bg-gray-700 disabled:cursor-not-allowed transition-colors duration-200 flex items-center space-x-2"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
              </svg>
              <span>{tr("Create Quick Reply")}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}

export default CreateQuickReplyModal;