import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect, useMemo } from 'react';
import { X, Send, AlertCircle, ChevronDown, FileText, Edit3, CheckCircle, XCircle } from 'lucide-react';
import { useToast } from '../../hooks/use-toast';
import { extractParameterNames, getParameterDescription, replaceTemplateParameters, getParameterFallback } from '@/utils/templateFallbacks';
import { useChatRedux } from '@/hooks/useChatRedux';

interface TemplateModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSendTemplate: (templateData: any, parameters: string[], buttonValues: any, placeholderNames?: string[], selectedTemplate?: any) => void;
  templates: any[];
  conversationData?: any;
  user?: any;
}

export const TemplateModal: React.FC<TemplateModalProps> = ({
  isOpen,
  onClose,
  onSendTemplate,
  templates,
  conversationData,
  user
}) => {
  const [selectedTemplate, setSelectedTemplate] = useState<any>(null);
  const [parameterValues, setParameterValues] = useState<string[]>([]);
  const [placeholderNames, setPlaceholderNames] = useState<string[]>([]);
  const [previewContent, setPreviewContent] = useState('');
  const [isDropdownOpen, setIsDropdownOpen] = useState(false);
  const [showConfirmation, setShowConfirmation] = useState(false);
  const { toast } = useToast();
  const { messages} = useChatRedux();
  const [buttonValues, setButtonValues] = useState({});
  const [templateSearch, setTemplateSearch] = useState('');

  const filteredTemplates = useMemo(() => {
    const q = templateSearch.trim().toLowerCase();
    if (!q) return templates || [];
    return (templates || []).filter((t: any) =>
      [t.name, t.title, t.category, t.language].some((v) =>
        String(v || '').toLowerCase().includes(q)
      )
    );
  }, [templates, templateSearch]);


  // Process template for parameter extraction
  const processTemplate = (templateData: any) => {
    if (!templateData) return;

    let content = templateData.template || templateData.body || '';

    // Clean up HTML-like tags
    content = content.replace(/<br\s*\/?>/gi, '\n')
                    .replace(/<\/br\s*>/gi, '')
                    .replace(/\r\n/g, '\n')
                    .replace(/\r/g, '\n')
                    .trim();

    // Extract placeholders using the utility function
    const names = extractParameterNames(content);
    // 

    // Prepare custom mapping from input_map for positional parameters
    // Check both direct input_map and core_json.input_map
    const customMapping: Record<string, string> = {};
    const inputMap = templateData.input_map || templateData.core_json?.input_map;
    if (Array.isArray(inputMap)) {
      inputMap.forEach((mappedName, index) => {
        customMapping[(index + 1).toString()] = mappedName;
      });
    }
    // 

    // Auto-fill available parameters from conversation data
    const customerName = conversationData?.customerName || conversationData?.contact?.name || '';
    const customerPhone = conversationData?.phone || conversationData?.contact?.phone_e164 || '';
    const agentName = user?.name || 'Agent';
    let firstName = '';
    let lastName = '';
    if (customerName) {
      const nameParts = customerName.trim().split(' ');
      firstName = nameParts[0] || '';
      lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
    }

    const values = names.map(paramKey => {
      const key = paramKey.toLowerCase();

      // Handle positional parameters ({{1}}, {{2}}, etc.) using input_map if available
      if (/^\d+$/.test(key)) {
        const position = parseInt(key);
        const mappedName = customMapping[paramKey];

        if (mappedName) {
          // Use input_map to determine what to auto-fill
          const mappedKey = mappedName.toLowerCase();
          if (mappedKey === 'customer_name') {
            return customerName;
          } else if (mappedKey === 'agent_name') {
            return agentName;
          } else if (mappedKey === 'customer_phone') {
            return customerPhone || '';
          } else if (mappedKey === 'first_name') {
            return firstName;
          } else if (mappedKey === 'last_name') {
            return lastName;
          } else if (mappedKey === 'date') {
            return new Date().toLocaleDateString();
          } else if (mappedKey === 'time') {
            return new Date().toLocaleTimeString();
          } else if (mappedKey === 'company' || mappedKey === 'store') {
            return 'Your Company';
          } else {
            // For other mapped names, leave empty for user input
            return '';
          }
        } else {
          // Fallback to default positional logic if no input_map
          switch (position) {
            case 1:
              return customerName;
            case 2:
              return ''; // Amount - leave empty for user input
            case 3:
              return agentName;
            case 4:
              return customerPhone || '';
            case 5:
              return new Date().toLocaleDateString();
            case 6:
              return ''; // Order ID - leave empty for user input
            case 7:
              return ''; // Product - leave empty for user input
            case 8:
              return ''; // Address - leave empty for user input
            case 9:
              return ''; // Status - leave empty for user input
            case 10:
              return 'Your Company';
            default:
              return '';
          }
        }
      }
      // Handle named parameters (legacy support)
      else {
        // Agent name parameters (check for 'agent' first to avoid conflicts)
        if (key.includes('agent')) {
          return agentName;
        }
        // Customer name parameters (more specific matching)
        else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
          return customerName;
        }
        // First name variations
        else if (key === 'firstname' || key === 'first_name' || key === 'first') {
          return firstName;
        }
        // Last name variations
        else if (key === 'lastname' || key === 'last_name' || key === 'last') {
          return lastName;
        }
        // Phone-related parameters
        else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
          return customerPhone || '';
        }
        // Date/time parameters
        else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
          return new Date().toLocaleDateString();
        } else if (key.includes('time')) {
          return new Date().toLocaleTimeString();
        }
        // Default to empty for unknown parameters
        else {
          return '';
        }
      }
    });

    setPlaceholderNames(names);
    setParameterValues(values);
    updatePreview(content, names, values, customMapping, inputMap);
  };

  // Update preview with current parameter values
  const updatePreview = (content: string, names: string[], values: string[], customMapping?: Record<string, string>, inputMap?: any[]) => {
    const preview = replaceTemplateParameters(content, values, customMapping);
    setPreviewContent(preview);
  };

  // Handle template selection
  const handleTemplateSelect = (template: any) => {
    setSelectedTemplate(template);
    processTemplate(template);
    setIsDropdownOpen(false);
  };

  // Handle parameter value change
  const handleParameterChange = (index: number, value: string) => {
    const newValues = [...parameterValues];
    newValues[index] = value;
    setParameterValues(newValues);
    
    if (selectedTemplate) {
      const content = selectedTemplate.template || selectedTemplate.body || '';
      // Prepare custom mapping from input_map for positional parameters
      const customMapping: Record<string, string> = {};
      const inputMap = selectedTemplate.input_map || selectedTemplate.core_json?.input_map;
      if (Array.isArray(inputMap)) {
        inputMap.forEach((mappedName, index) => {
          customMapping[(index + 1).toString()] = mappedName;
        });
      }
      updatePreview(content, placeholderNames, newValues, customMapping);
    }
  };

  // Handle send confirmation
  const handleSendConfirmation = () => {
    if (!selectedTemplate) {
      toast({
        title: "No Template Selected",
        description: "Please select a template before sending.",
        icon: <XCircle className="h-5 w-5 text-red-600" />,
        variant: "destructive"
      });
      return;
    }

    setShowConfirmation(true);
  };

  // Handle confirmed send
  const handleConfirmedSend = () => {
    if (selectedTemplate) {
      // Check if all required parameters are filled
      const emptyParamIndices = parameterValues
        .map((value, index) => (!value || value.trim() === '') ? index : -1)
        .filter(index => index !== -1);

      if (emptyParamIndices.length > 0) {
        // Get parameter names from input_map if available, otherwise use placeholder names
        const inputMap = selectedTemplate.input_map || selectedTemplate.core_json?.input_map;
        const emptyParamNames = emptyParamIndices.map(index => {
          const paramKey = placeholderNames[index];
          if (Array.isArray(inputMap) && inputMap[index]) {
            return inputMap[index];
          }
          return paramKey;
        }).join(', ');

        toast({
          title: "Missing Parameters",
          description: `Please fill in the following required parameters: ${emptyParamNames}`,
          icon: <XCircle className="h-5 w-5 text-red-600" />,
          variant: "destructive"
        });
        setShowConfirmation(false);
        return;
      }

      // Check if button parameters are required and filled
      if (selectedTemplate.button_params && selectedTemplate.button_params.length > 0) {
        const emptyButtonParams = selectedTemplate.button_params.filter(param => {
          const label = param.label || param.text || `Button ${selectedTemplate.button_params.indexOf(param) + 1}`;
          return !buttonValues[label] || buttonValues[label].trim() === '';
        });

        if (emptyButtonParams.length > 0) {
          const emptyLabels = emptyButtonParams.map(param =>
            param.label || param.text || `Button ${selectedTemplate.button_params.indexOf(param) + 1}`
          ).join(', ');

          toast({
            title: "Missing Button Parameters",
            description: `Please fill in the following button parameters: ${emptyLabels}`,
            icon: <XCircle className="h-5 w-5 text-red-600" />,
            variant: "destructive"
          });
          setShowConfirmation(false);
          return;
        }
      }

      const buttonValueArray = Object.keys(buttonValues).map(label => {
        const value = buttonValues[label];
        // Special handling for payment_link template
        if (selectedTemplate?.name === 'payment_link') {
          const urlMatch = value.match(/\/([^\/]+)$/);
          return urlMatch ? urlMatch[1] : value;
        }
        return getParameterFallback(label, value, selectedTemplate?.parameter_mapping || selectedTemplate?.custom_mapping);
      });
      onSendTemplate(selectedTemplate, parameterValues, buttonValueArray, placeholderNames, selectedTemplate);

      // Show success toast
      toast({
        title: "Template Sent Successfully! ✨",
        description: "Your template message has been sent to the customer.",
        icon: <CheckCircle className="h-5 w-5 text-green-600" />,
        className: "border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300"
      });

      setShowConfirmation(false);
      onClose();
    }
  };

  // Handle cancel confirmation
  const handleCancelConfirmation = () => {
    setShowConfirmation(false);
  };

  const isTemplateSendable = (template_id: string) => {
    const now = new Date();
    const twentyFourHoursAgo = new Date(now.getTime() - 24 * 60 * 60 * 1000);

    // Check and prevent sending if the user has responsed within last 24 hours.
    const customerResponses = messages?.some(m => m?.type === 'received' && new Date(m.created_at) >= twentyFourHoursAgo);

    // Check and prevent sending if the same template has been sent within last 24 hours.
    const templateAlreadySent = messages?.some(m =>
      m.isTemplate && String(m.template_id) === String(template_id) &&
      new Date(m.created_at) >= twentyFourHoursAgo
    );

    // 
    if (!customerResponses && templateAlreadySent) {
      return false;
    }

    // Allow/Enable sending template
    return true;
  }

  const getTemplateTimeRemaining = (template_id: string) => {
    if (isTemplateSendable(template_id)) {
      return null; // Template is sendable
    }

    // Find the most recent time this template was sent
    const templateMessages = messages?.filter(m =>
      m.isTemplate && String(m.template_id) === String(template_id)
    );

    if (!templateMessages || templateMessages.length === 0) {
      return null;
    }

    // Get the most recent send time
    const lastSentTime = Math.max(...templateMessages.map(m => new Date(m.created_at).getTime()));
    const now = new Date().getTime();
    const twentyFourHoursMs = 24 * 60 * 60 * 1000;
    const timeElapsed = now - lastSentTime;
    const timeRemaining = twentyFourHoursMs - timeElapsed;

    if (timeRemaining <= 0) {
      return null; // Should be sendable now
    }

    // Convert to hours and minutes
    const hoursRemaining = Math.floor(timeRemaining / (60 * 60 * 1000));
    const minutesRemaining = Math.floor((timeRemaining % (60 * 60 * 1000)) / (60 * 1000));

    return { hours: hoursRemaining, minutes: minutesRemaining };
  }

  // Reset modal state when closed
  useEffect(() => {
    if (!isOpen) {
      setSelectedTemplate(null);
      setParameterValues([]);
      setPlaceholderNames([]);
      setPreviewContent('');
      setIsDropdownOpen(false);
      setShowConfirmation(false);
      setButtonValues({});
    }
  }, [isOpen]);

    const handleButtonParameterChange = (label, value) => {
    setButtonValues(prev => ({
      ...prev,
      [label]: value,
    }));
  };

  if (!isOpen) return null;

  return (
    <>
      {/* Backdrop */}
      <div 
        className="fixed inset-0 bg-black/50 dark:bg-black/70 backdrop-blur-sm md:bg-transparent md:backdrop-blur-0 z-40 transition-opacity duration-300"
        onClick={onClose}
      />
      
      {/* Modal */}
      <div className="fixed inset-0 z-50 flex items-center justify-center md:justify-end p-2 md:p-4 md:pl-24 pointer-events-none">
        <div className="bg-white dark:bg-gray-900 rounded-xl shadow-xl w-full max-w-5xl md:max-w-[calc(100vw-24rem)] max-h-[90vh] overflow-hidden transform transition-all duration-300 scale-100 border border-gray-200 dark:border-gray-700 pointer-events-auto">
          
          {/* Header - Compact */}
          <div className="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20">
            <div className="flex items-center space-x-2">
              <div className="p-1.5 bg-blue-100 dark:bg-blue-900/40 rounded-md">
                <FileText className="w-4 h-4 text-blue-600 dark:text-blue-400" />
              </div>
              <div>
                <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Send Template</h2>
                <p className="text-xs text-gray-600 dark:text-gray-400">Select and customize</p>
              </div>
            </div>
            <button
              onClick={onClose}
              className="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-md transition-colors duration-200"
            >
              <X className="w-4 h-4 text-gray-500 dark:text-gray-400" />
            </button>
          </div>
          
          {/* Content - Compact */}
          <div className="p-3 md:p-4 max-h-[calc(80vh-120px)] overflow-y-auto custom-scrollbar">
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-4">
              <div className="lg:col-span-7 space-y-3 md:space-y-4">
            
            {/* Template Selection Dropdown - Smaller */}
            <div className="space-y-1.5">
              <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">
                {tr("Template")}
              </label>
              <input
                value={templateSearch}
                onChange={(e) => setTemplateSearch(e.target.value)}
                placeholder="Search template by name/category..."
                className="w-full p-2 text-sm border border-gray-200 dark:border-gray-700 rounded-md bg-white dark:bg-gray-800 mb-2"
              />
              <div className="relative">
                <button
                  onClick={() => setIsDropdownOpen(!isDropdownOpen)}
                  className="w-full p-3 text-left bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-200 flex items-center justify-between text-sm"
                >
                  <span className={selectedTemplate ? "text-gray-900 dark:text-white" : "text-gray-500 dark:text-gray-400"}>
                    {selectedTemplate ? 
                      (selectedTemplate.name || selectedTemplate.title || 'Selected Template') : 
                      'Choose a template...'
                    }
                  </span>
                  <ChevronDown className={`w-5 h-5 text-gray-400 dark:text-gray-500 transition-transform duration-200 ${isDropdownOpen ? 'rotate-180' : ''}`} />
                </button>
                
                {isDropdownOpen && (
                  <div className="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md shadow-lg z-10 max-h-60 overflow-y-auto custom-scrollbar">
                    {filteredTemplates && filteredTemplates.length > 0 ? (
                      filteredTemplates?.map((template, index) => {
                        const canSend = isTemplateSendable(template.id);
                        const timeRemaining = getTemplateTimeRemaining(template.id);
                        return (
                          <button
                            key={template.id || index}
                            onClick={() => canSend && handleTemplateSelect(template)}
                            disabled={!canSend}
                            className={`w-full p-3 text-left transition-colors duration-200 border-b border-gray-100 dark:border-gray-700 last:border-b-0 flex items-center justify-between ${
                              canSend
                                ? 'hover:bg-blue-50 dark:hover:bg-blue-900/20 cursor-pointer'
                                : 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-gray-800/50'
                            }`}
                          >
                            <div className="flex-1">
                              <div className={`font-medium text-sm ${canSend ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400'}`}>
                                {template.name || template.title || `Template ${index + 1}`}
                                {!canSend && timeRemaining && (
                                  <span className="ml-2 text-xs text-red-500 dark:text-red-400 font-normal">
                                    ({timeRemaining.hours}h {timeRemaining.minutes}m remaining)
                                  </span>
                                )}
                              </div>
                              {template.category && (
                                <div className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                  {template.category}
                                </div>
                              )}
                            </div>
                            <div className="text-xs text-gray-400 dark:text-gray-500 ml-2">
                              {template.language || 'EN'}
                            </div>
                          </button>
                        );
                      })
                    ) : (
                      <div className="p-4 text-center text-gray-500 dark:text-gray-400">
                        <div className="text-sm">No templates available</div>
                        <div className="text-xs mt-1 text-gray-400 dark:text-gray-500">Check your API connection or create templates in your backend</div>
                      </div>
                    )}
                  </div>
                )}
              </div>
            </div>

            {/* Parameter Editing Section - Compact */}
            {selectedTemplate && placeholderNames.length > 0 && (
              <div className="space-y-3">
                <div className="flex items-center space-x-1.5">
                  <Edit3 className="w-3.5 h-3.5 text-blue-600 dark:text-blue-400" />
                  <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">
                    {tr("Parameters")}
                  </label>
                </div>
                
                <div className="space-y-2">
                  {(() => {
                    // Prepare custom mapping from input_map for positional parameters
                    const inputMapCustomMapping: Record<string, string> = {};
                    const inputMap = selectedTemplate?.input_map || selectedTemplate?.core_json?.input_map;
                    if (Array.isArray(inputMap)) {
                      inputMap.forEach((mappedName, index) => {
                        inputMapCustomMapping[(index + 1).toString()] = mappedName;
                      });
                    }
                    // 
                    return placeholderNames.map((name, index) => (
                      <div key={index} className="space-y-1">
                        <label className="block text-xs font-medium text-gray-600 dark:text-gray-400">
                          {getParameterDescription(name, inputMapCustomMapping)}
                        </label>
                        <input
                          type="text"
                          value={parameterValues[index] || ''}
                          onChange={(e) => handleParameterChange(index, e.target.value)}
                          placeholder={`Enter ${getParameterDescription(name, inputMapCustomMapping).toLowerCase()}...`}
                          className="w-full p-2 text-sm border border-gray-200 dark:border-gray-700 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500"
                        />
                        <div className="text-xs text-gray-400 dark:text-gray-500">
                          Will default to: <span className="font-medium text-gray-500 dark:text-gray-400">"{getParameterFallback(name, '', inputMapCustomMapping)}"</span> if left empty
                        </div>
                      </div>
                    ));
                  })()}
                </div>
              </div>
            )}

            {Array.isArray(selectedTemplate?.button_params) && selectedTemplate?.button_params?.map((param, index) => {
              const label = param.label || param.text || `Button ${index + 1}`;
              const value = buttonValues[label] || '';
              const hint = param.hints || param.text || `Enter ${label.toLowerCase()}...`;
              return (
                <div key={index} className="space-y-1">
                  <label className="block text-xs font-medium text-gray-600 dark:text-gray-400">
                    {getParameterDescription(label)}
                  </label>

                  <input
                    type="text"
                    value={value}
                    onChange={(e) => handleButtonParameterChange(label, e.target.value)}
                    placeholder={`${hint} (leave empty for default)`}
                    className="w-full p-2 text-sm border border-gray-200 dark:border-gray-700 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500"
                  />

                  <div className="text-xs text-gray-400 dark:text-gray-500">
                    Will default to:{" "}
                    <span className="font-medium text-gray-500 dark:text-gray-400">
                      "{getParameterFallback(label, '')}"
                    </span>{" "}
                    if left empty
                  </div>
                </div>
              );
            })}
            </div>

            {/* Template Preview - Compact */}
            <div className="lg:col-span-5 space-y-1.5">
                <label className="block text-xs font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">
                  {tr("Preview")}
                </label>
                <div className="p-3 bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-md min-h-[320px]">
                  {selectedTemplate && (
                    <div className="mb-3 pb-3 border-b border-gray-200 dark:border-gray-700">
                      <div className="text-sm font-semibold text-gray-900 dark:text-white">
                        {selectedTemplate.name || selectedTemplate.title || 'Selected Template'}
                      </div>
                      <div className="text-xs text-gray-500 mt-1">
                        {(selectedTemplate.language || 'EN')} • {(selectedTemplate.category || 'general')}
                      </div>
                    </div>
                  )}
                  <pre className="whitespace-pre-wrap text-xs text-gray-700 dark:text-gray-300 font-sans leading-relaxed">
                    {selectedTemplate ? (previewContent || 'Template content will appear here...') : 'Select a template to preview'}
                  </pre>
                </div>
            </div>
            </div>
            

            {/* Warning if no template selected */}
            {!selectedTemplate && (
              <div className="flex items-center space-x-3 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
                <AlertCircle className="w-5 h-5 text-amber-600 dark:text-amber-500 flex-shrink-0" />
                <p className="text-sm text-amber-800 dark:text-amber-300">
                  Please select a template from the dropdown above to start customizing your message.
                </p>
              </div>
            )}
          </div>
          
          {/* Footer - Compact */}
          <div className="flex items-center justify-end space-x-2 p-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
            <button
              onClick={onClose}
              className="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
            >
              {tr("Cancel")}
            </button>
            <button
              onClick={handleSendConfirmation}
              disabled={!selectedTemplate}
              className="px-4 py-2 text-sm bg-blue-600 dark:bg-blue-600 text-white rounded-md hover:bg-blue-700 dark:hover:bg-blue-500 disabled:bg-gray-300 dark:disabled:bg-gray-700 disabled:cursor-not-allowed transition-colors duration-200 flex items-center space-x-1.5"
            >
              <Send className="w-3.5 h-3.5" />
              <span>{tr("Send")}</span>
            </button>
          </div>
        </div>
      </div>

      {/* Confirmation Dialog */}
      {showConfirmation && (
        <div className="fixed inset-0 bg-black/60 dark:bg-black/80 flex items-center justify-center z-50">
          <div className="bg-white dark:bg-gray-900 rounded-lg shadow-xl max-w-md w-full mx-4 border border-gray-200 dark:border-gray-700">
            <div className="p-6">
              <div className="flex items-center space-x-3 mb-4">
                <div className="w-12 h-12 bg-blue-100 dark:bg-blue-900/40 rounded-full flex items-center justify-center">
                  <Send className="w-6 h-6 text-blue-600 dark:text-blue-400" />
                </div>
                <div>
                  <h3 className="text-lg font-semibold text-gray-900 dark:text-white">Confirm Template Send</h3>
                  <p className="text-sm text-gray-600 dark:text-gray-400">Are you sure you want to send this template?</p>
                </div>
              </div>

              {selectedTemplate && (
                <div className="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 mb-4">
                  <p className="text-sm font-medium text-gray-900 dark:text-white mb-2">
                    {selectedTemplate.name || selectedTemplate.title || 'Selected Template'}
                  </p>
                  <div className="text-sm text-gray-600 dark:text-gray-400 max-h-32 overflow-y-auto custom-scrollbar">
                    {previewContent || 'Template preview not available'}
                  </div>
                </div>
              )}

              <div className="flex items-center justify-end space-x-3">
                <button
                  onClick={handleCancelConfirmation}
                  className="px-4 py-2 text-sm text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200"
                >
                  No, Cancel
                </button>
                <button
                  onClick={handleConfirmedSend}
                  className="px-4 py-2 text-sm bg-blue-600 dark:bg-blue-600 text-white rounded-md hover:bg-blue-700 dark:hover:bg-blue-500 transition-colors duration-200 flex items-center space-x-2"
                >
                  <Send className="w-4 h-4" />
                  <span>Yes, Send</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </>
  );
};
