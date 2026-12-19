import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect, useMemo } from 'react';
import { X, Plus, Trash2 } from 'lucide-react';
import { useToast } from '../../../hooks/use-toast';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { useAuth } from '../../../contexts/AuthContext';

interface Button {
  type: 'URL' | 'PHONE_NUMBER' | 'QUICK_REPLY' | 'COPY_CODE' | 'OTP';
  text: string;
  url?: string;
  phone_number?: string;
  example?: string[];
}

interface CreateTemplateModalProps {
  isOpen: boolean;
  onClose: () => void;
  onCreateTemplate: (templateData: any) => void;
  editingTemplate?: any;
  isViewOnly?: boolean;
}

export const CreateTemplateModal: React.FC<CreateTemplateModalProps> = ({
  isOpen,
  onClose,
  onCreateTemplate,
  editingTemplate,
  isViewOnly = false
}) => {
  const [form, setForm] = useState({
    name: '',
    language: 'en',
    category: 'UTILITY',
    body_text: '',
    header_text: '',
    header_type: '',
    footer_text: '',
    buttons: [] as Button[],
    input_map: [] as string[]
  });
  const { toast } = useToast();
  const { user } = useAuth();
  const isSuperAdmin = user?.is_super_admin === 1;

  // Calculate detected parameters and unmapped ones
  const detectedParams = useMemo(() => {
    const matches = form.body_text.match(/\{\{(\d+)\}\}/g);
    if (!matches) return [];
    return [...new Set(matches.map(match => parseInt(match.replace(/[{}]/g, ''))))].sort((a, b) => a - b);
  }, [form.body_text]);

  const unmappedParams = useMemo(() => {
    return detectedParams.filter(paramNum => !form.input_map[paramNum - 1] || form.input_map[paramNum - 1] === '');
  }, [detectedParams, form.input_map]);

  // Reset form when modal closes or editing template changes
  useEffect(() => {
    if (!isOpen) {
      setForm({
        name: '',
        language: 'en',
        category: 'UTILITY',
        body_text: '',
        header_text: '',
        header_type: '',
        footer_text: '',
        buttons: [],
        input_map: []
      });
    } else if (editingTemplate) {
      // Populate form with editing template data
      setForm({
        name: editingTemplate.name || '',
        language: editingTemplate.language || 'en',
        category: editingTemplate.category || 'UTILITY',
        body_text: editingTemplate.body_text || editingTemplate.template || '',
        header_text: editingTemplate.header_text || '',
        header_type: editingTemplate.header_type || '',
        footer_text: editingTemplate.footer_text || '',
        buttons: editingTemplate.buttons || [],
        input_map: editingTemplate.input_map || []
      });
    }
  }, [isOpen, editingTemplate]);

  const handleSubmit = () => {
    if (!isSuperAdmin && editingTemplate) {
      toast({
        title: "Access Denied",
        description: "You don't have permission to edit templates.",
        variant: "destructive"
      });
      return;
    }

    if (!form.name.trim()) {
      toast({
        title: "Name Required",
        description: "Please enter a template name.",
        variant: "destructive"
      });
      return;
    }

    if (!form.body_text.trim()) {
      toast({
        title: "Body Text Required",
        description: "Please enter the template body text.",
        variant: "destructive"
      });
      return;
    }

    // Prepare the data for submission
    const templateData = {
      ...form,
      // Map body_text to template field for backend compatibility
      template: form.body_text,
      // Ensure status is set for updates
      ...(editingTemplate ? { status: editingTemplate.status || 'DRAFT' } : {})
    };

    // Remove body_text since backend expects template
    delete templateData.body_text;

    onCreateTemplate(templateData);
    onClose();
  };

  if (!isOpen) return null;

  return (
    <>
      {/* Backdrop */}
      <div
        className="fixed inset-0 bg-black/50 backdrop-blur-sm z-40 transition-opacity duration-300"
        onClick={onClose}
      />

      {/* Modal */}
      <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div className="bg-white rounded-xl shadow-xl w-full max-w-md max-h-[90vh] overflow-hidden transform transition-all duration-300 scale-100">

          {/* Header */}
          <div className="flex items-center justify-between p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50">
            <div className="flex items-center space-x-2">
              <div className="p-1.5 bg-blue-100 rounded-md">
                <Plus className="w-4 h-4 text-blue-600" />
              </div>
              <div>
                <h2 className="text-lg font-semibold text-gray-900">
                  {isViewOnly ? 'View Template' : editingTemplate ? 'Edit Template' : 'Create Template'}
                </h2>
                <p className="text-xs text-gray-600">
                  {isViewOnly ? 'Template details (read-only)' : editingTemplate ? 'Update template details' : 'Fill in the details'}
                </p>
              </div>
            </div>
            <button
              onClick={onClose}
              className="p-1.5 hover:bg-gray-100 rounded-md transition-colors duration-200"
            >
              <X className="w-4 h-4 text-gray-500" />
            </button>
          </div>

          {/* Content */}
          <div className="p-4 space-y-4 max-h-[calc(80vh-120px)] overflow-y-auto">
            {isViewOnly && (
              <div className="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                <p className="text-sm text-blue-800">
                  📖 You are viewing this template in read-only mode.
                </p>
              </div>
            )}

            <div>
              <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                Template Name
              </label>
              <input
                type="text"
                value={form.name}
                onChange={(e) => setForm({...form, name: e.target.value})}
                placeholder="Enter template name..."
                className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                disabled={isViewOnly}
              />
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                  {tr("Language")}
                </label>
                <input
                  type="text"
                  value={form.language}
                  onChange={(e) => setForm({...form, language: e.target.value})}
                  placeholder="en"
                  className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                  disabled={isViewOnly}
                />
              </div>

              <div>
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                  {tr("Category")}
                </label>
                <select
                  value={form.category}
                  onChange={(e) => setForm({...form, category: e.target.value})}
                  className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                  disabled={isViewOnly}
                >
                  <option value="UTILITY">Utility</option>
                  <option value="MARKETING">Marketing</option>
                  <option value="AUTHENTICATION">Authentication</option>
                </select>
              </div>
            </div>

            <div>
              <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                Header Type
              </label>
              <select
                value={form.header_type}
                onChange={(e) => setForm({...form, header_type: e.target.value})}
                className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                disabled={isViewOnly}
              >
                <option value="">No header</option>
                <option value="TEXT">{tr("Text")}</option>
                <option value="IMAGE">Image</option>
                <option value="DOCUMENT">Document</option>
                <option value="VIDEO">Video</option>
              </select>
            </div>

            {form.header_type === 'TEXT' && (
              <div>
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                  Header Text
                </label>
                <input
                  type="text"
                  value={form.header_text}
                  onChange={(e) => setForm({...form, header_text: e.target.value})}
                  placeholder="Enter header text..."
                  className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                  disabled={isViewOnly}
                />
              </div>
            )}

            <div>
              <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                Body Text
              </label>
              <textarea
                value={form.body_text}
                onChange={(e) => {
                  const newBodyText = e.target.value;
                  setForm({...form, body_text: newBodyText});

                  // Auto-update input_map based on {{number}} patterns found in body text
                  const matches = newBodyText.match(/\{\{(\d+)\}\}/g);
                  if (matches) {
                    const paramNumbers = [...new Set(matches.map(match => parseInt(match.replace(/[{}]/g, ''))))].sort((a, b) => a - b);
                    const maxParam = Math.max(...paramNumbers);
                    const newInputMap = Array.from({ length: maxParam }, (_, index) => form.input_map[index] || ''); // Keep existing mappings
                    setForm(prev => ({...prev, input_map: newInputMap}));
                  } else {
                    // No parameters found, clear input_map
                    setForm(prev => ({...prev, input_map: []}));
                  }
                }}
                placeholder="Enter template body text with {{1}}, {{2}}..."
                rows={4}
                className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                disabled={isViewOnly}
              />
            </div>

            {/* Parameter Mapping Section */}
            <div className="space-y-3">
              <div className="flex items-center justify-between">
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide">
                  Parameter Mapping
                </label>
                {unmappedParams.length > 0 && (
                  <div className="flex items-center space-x-1 text-xs text-amber-600 bg-amber-50 px-2 py-1 rounded-md">
                    <span>⚠️</span>
                    <span>{unmappedParams.length} unmapped parameter{unmappedParams.length > 1 ? 's' : ''}</span>
                  </div>
                )}
              </div>

              {detectedParams.map((paramNum) => {
                const paramValue = form.input_map[paramNum - 1] || '';
                const isUnmapped = !paramValue;

                return (
                  <div key={paramNum} className={`border rounded-md p-3 space-y-2 ${isUnmapped ? 'border-amber-300 bg-amber-50' : 'border-gray-200'}`}>
                    <div className="flex items-center justify-between">
                      <span className="text-xs font-medium text-gray-700">Parameter {`{{${paramNum}}}`}</span>
                      {!isViewOnly && paramValue && (
                        <button
                          type="button"
                          onClick={() => {
                            const newInputMap = [...form.input_map];
                            newInputMap[paramNum - 1] = '';
                            setForm({...form, input_map: newInputMap});
                          }}
                          className="px-2 py-1 text-xs text-red-800 bg-red-100 border border-red-500 rounded-lg hover:bg-red-200"
                          title="Clear selection"
                        >
                          {tr("Clear")}
                        </button>
                      )}
                    </div>

                    <div>
                      <label className="block text-xs text-gray-600 mb-1">What should this parameter represent?</label>
                      <Select
                        value={paramValue}
                        onValueChange={(value) => {
                          const newInputMap = [...form.input_map];
                          // Ensure array is large enough
                          while (newInputMap.length < paramNum) {
                            newInputMap.push('');
                          }
                          newInputMap[paramNum - 1] = value.replace(/ /g, '_'); // Convert spaces to underscores
                          setForm({...form, input_map: newInputMap});
                        }}
                        disabled={isViewOnly}
                      >
                        <SelectTrigger className="w-full">
                          <SelectValue placeholder="Select parameter type..." />
                        </SelectTrigger>
                        <SelectContent>
                          <SelectItem value="customer_name">👤 Customer Name</SelectItem>
                          <SelectItem value="first_name">👤 First Name</SelectItem>
                          <SelectItem value="last_name">👤 Last Name</SelectItem>
                          <SelectItem value="customer_phone">📞 Customer Phone</SelectItem>
                          <SelectItem value="agent_name">👨‍💼 Agent Name</SelectItem>
                          <SelectItem value="company">🏢 Company Name</SelectItem>
                          <SelectItem value="order_id">📦 Order ID</SelectItem>
                          <SelectItem value="amount">💰 Amount/Price</SelectItem>
                          <SelectItem value="product">📦 Product/Item</SelectItem>
                          <SelectItem value="status">📊 Status</SelectItem>
                          <SelectItem value="address">📍 Address/Location</SelectItem>
                          <SelectItem value="date">📅 Date</SelectItem>
                          <SelectItem value="time">⏰ Time</SelectItem>
                        </SelectContent>
                      </Select>
                    </div>
                  </div>
                );
              })}

              {detectedParams.length === 0 && (
                <div className="text-xs text-gray-500 italic">
                  No parameters detected in body text. Add &#123;&#123;1&#125;&#125;, &#123;&#123;2&#125;&#125;, etc. to the body text to define parameters.
                </div>
              )}
            </div>

            <div>
              <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide mb-1">
                Footer Text (Optional)
              </label>
              <input
                type="text"
                value={form.footer_text}
                onChange={(e) => setForm({...form, footer_text: e.target.value})}
                placeholder="Enter footer text..."
                className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                disabled={isViewOnly}
              />
            </div>

            {/* Buttons Section */}
            <div className="space-y-3">
              <div className="flex items-center justify-between">
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide">
                  Buttons (Optional)
                </label>
                {!isViewOnly && (
                  <button
                    type="button"
                    onClick={() => setForm({...form, buttons: [...form.buttons, { type: 'QUICK_REPLY', text: '' }]})}
                    className="text-xs bg-blue-50 text-blue-600 px-2 py-1 rounded-md hover:bg-blue-100 flex items-center space-x-1"
                  >
                    <Plus className="w-3 h-3" />
                    <span>Add Button</span>
                  </button>
                )}
              </div>

              {form.buttons.map((button, index) => (
                <div key={index} className="border border-gray-200 rounded-md p-3 space-y-2">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-medium text-gray-700">Button {index + 1}</span>
                    {!isViewOnly && (
                      <button
                        type="button"
                        onClick={() => setForm({...form, buttons: form.buttons.filter((_, i) => i !== index)})}
                        className="text-red-500 hover:text-red-700"
                      >
                        <Trash2 className="w-3 h-3" />
                      </button>
                    )}
                  </div>

                  <div className="grid grid-cols-2 gap-2">
                    <div>
                      <label className="block text-xs text-gray-600 mb-1">Type</label>
                      <select
                        value={button.type}
                        onChange={(e) => {
                          const newButtons = [...form.buttons];
                          newButtons[index] = { ...newButtons[index], type: e.target.value as Button['type'] };
                          setForm({...form, buttons: newButtons});
                        }}
                        className="w-full p-1.5 text-xs border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        disabled={isViewOnly}
                      >
                        <option value="QUICK_REPLY">Quick Reply</option>
                        <option value="URL">URL</option>
                        <option value="PHONE_NUMBER">{tr("Phone")}</option>
                        <option value="COPY_CODE">Copy Code</option>
                        <option value="OTP">OTP</option>
                      </select>
                    </div>

                    <div>
                      <label className="block text-xs text-gray-600 mb-1">{tr("Text")}</label>
                      <input
                        type="text"
                        value={button.text}
                        onChange={(e) => {
                          const newButtons = [...form.buttons];
                          newButtons[index] = { ...newButtons[index], text: e.target.value };
                          setForm({...form, buttons: newButtons});
                        }}
                        placeholder="Button text..."
                        className="w-full p-1.5 text-xs border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        disabled={isViewOnly}
                      />
                    </div>
                  </div>

                  {button.type === 'URL' && (
                    <div>
                      <label className="block text-xs text-gray-600 mb-1">URL</label>
                      <input
                        type="url"
                        value={button.url || ''}
                        onChange={(e) => {
                          const newButtons = [...form.buttons];
                          newButtons[index] = { ...newButtons[index], url: e.target.value };
                          setForm({...form, buttons: newButtons});
                        }}
                        placeholder="https://example.com"
                        className="w-full p-1.5 text-xs border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        disabled={isViewOnly}
                      />
                    </div>
                  )}

                  {button.type === 'PHONE_NUMBER' && (
                    <div>
                      <label className="block text-xs text-gray-600 mb-1">{tr("Phone Number")}</label>
                      <input
                        type="tel"
                        value={button.phone_number || ''}
                        onChange={(e) => {
                          const newButtons = [...form.buttons];
                          newButtons[index] = { ...newButtons[index], phone_number: e.target.value };
                          setForm({...form, buttons: newButtons});
                        }}
                        placeholder="+1234567890"
                        className="w-full p-1.5 text-xs border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        disabled={isViewOnly}
                      />
                    </div>
                  )}

                  {(button.type === 'COPY_CODE' || button.type === 'URL') && (
                    <div>
                      <label className="block text-xs text-gray-600 mb-1">Example</label>
                      <input
                        type="text"
                        value={button.example?.[0] || ''}
                        onChange={(e) => {
                          const newButtons = [...form.buttons];
                          newButtons[index] = { ...newButtons[index], example: [e.target.value] };
                          setForm({...form, buttons: newButtons});
                        }}
                        placeholder="Example value..."
                        className="w-full p-1.5 text-xs border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
                        disabled={isViewOnly}
                      />
                    </div>
                  )}
                </div>
              ))}
            </div>

            {/* Preview */}
            {form.body_text && (
              <div className="space-y-1.5">
                <label className="block text-xs font-medium text-gray-700 uppercase tracking-wide">
                  {tr("Preview")}
                </label>
                <div className="p-3 bg-gray-50 border border-gray-200 rounded-md">
                  {form.header_type === 'TEXT' && form.header_text && (
                    <div className="font-medium text-gray-900 mb-2">{form.header_text}</div>
                  )}
                  <pre className="whitespace-pre-wrap text-xs text-gray-700 font-sans leading-relaxed">
                    {form.body_text}
                  </pre>
                  {form.footer_text && (
                    <div className="text-xs text-gray-500 mt-2 italic">{form.footer_text}</div>
                  )}
                  {form.buttons.length > 0 && (
                    <div className="mt-3 space-y-1">
                      {form.buttons.map((btn, idx) => (
                        <div key={idx} className="text-xs bg-blue-50 text-blue-700 px-2 py-1 rounded inline-block mr-1">
                          {btn.text}
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>
            )}
          </div>

          {/* Footer */}
          <div className="flex items-center justify-end space-x-2 p-4 border-t border-gray-200 bg-gray-50">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            {isSuperAdmin && (
              <button
                onClick={handleSubmit}
                className="px-4 py-2 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors duration-200 flex items-center space-x-1.5"
              >
                {editingTemplate ? (
                  <>
                    <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                    <span>{tr("Update")}</span>
                  </>
                ) : (
                  <>
                    <Plus className="w-3.5 h-3.5" />
                    <span>{tr("Create")}</span>
                  </>
                )}
              </button>
            )}
          </div>
        </div>
      </div>
    </>
  );
};