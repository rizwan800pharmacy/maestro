import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect, useCallback, useRef } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { MessageSquare, Phone, User, ChevronDown, Search, X } from 'lucide-react';
import ReactCountryFlag from 'react-country-flag';
import { useToast } from '@/hooks/use-toast';
import {api} from '@/services/http';
import { extractParameterNames, getParameterDescription, replaceTemplateParameters, getParameterFallback } from '@/utils/templateFallbacks';
import { useChatRedux } from '@/hooks/useChatRedux';
import { useAuth } from '@/contexts/AuthContext';
import { useAppSelector } from '@/redux/hooks';

interface Template {
  id: number;
  name: string;
  language: string;
  placeholders?: number;
  template?: string; // The actual template content
  components?: any;
  button_params?: any[];
  parameter_mapping?: Record<string, string>;
  custom_mapping?: Record<string, string>;
  input_map?: any[];
  core_json?: {
    input_map?: any[];
    [key: string]: any;
  };
}

interface Customer {
  id: number;
  name: string;
  lastname?: string;
  phone: string;
  phone_e164?: string;
  wa_id?: string;
  blocked?: boolean;
  labels?: any;
  locale?: string;
  created_at?: string;
  updated_at?: string;
}

interface NewChatModalProps {
  open: boolean;
  onClose: () => void;
  templates: Template[];
  onSent?: (phone: string) => void;
  preSelectedContact?: {
    name: string;
    phone: string;
    wa_id?: string;
  };
}

const countryCodes = [
  { code: '+971', country: 'AE', name: 'UAE' },
  { code: '+966', country: 'SA', name: 'Saudi Arabia' },
  { code: '+965', country: 'KW', name: 'Kuwait' },
  { code: '+973', country: 'BH', name: 'Bahrain' },
  { code: '+974', country: 'QA', name: 'Qatar' },
  { code: '+968', country: 'OM', name: 'Oman' },
  { code: '+1', country: 'US', name: 'United States' },
  { code: '+44', country: 'GB', name: 'United Kingdom' },
  { code: '+91', country: 'IN', name: 'India' },
  { code: '+60', country: 'MY', name: 'Malaysia' }
];

export const NewChatModal = ({ open, onClose, templates, onSent, preSelectedContact }: NewChatModalProps) => {
  const { toast } = useToast();
  const { setSelectedConversation, conversations } = useChatRedux();
  const { user } = useAuth();
  const { contacts, contactsLoading } = useAppSelector((state) => state.customers);
  
  // Form state
  const [phone, setPhone] = useState("");
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [countryCode, setCountryCode] = useState("+971");
  const [selectedTemplate, setSelectedTemplate] = useState<number | null>(null);
  const [templateParams, setTemplateParams] = useState<Record<string, string>>({});
  const [busy, setBusy] = useState(false);
  const [messages,setMessages] = useState([]); // Template status fix
  const [buttonValues, setButtonValues] = useState({});
  const [canSend, setCanSend] = useState(true);
  
  // Helper to get full customer name
  const getFullCustomerName = () => {
    return [firstName, lastName].filter(Boolean).join(' ').trim();
  };

  // Helper to highlight matching text
  const highlightMatch = (text: string, searchTerm: string) => {
    if (!searchTerm.trim()) return text;

    const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    const parts = text.split(regex);

    return parts.map((part, index) =>
      regex.test(part) ? (
        <span key={index} className="bg-yellow-200 dark:bg-yellow-800 px-0.5 rounded">
          {part}
        </span>
      ) : part
    );
  };
  
  // Customer search state
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [filteredCustomers, setFilteredCustomers] = useState<Customer[]>([]);
  const [showSearchDropdown, setShowSearchDropdown] = useState(false);
  const [selectedCustomer, setSelectedCustomer] = useState<Customer | null>(null);
  const [isLoadingCustomers, setIsLoadingCustomers] = useState(false);
  const [selectedIndex, setSelectedIndex] = useState(-1);
  const [isSearching, setIsSearching] = useState(false);
  const searchTimeoutRef = useRef<number | null>(null);
  const [existingContactQuery, setExistingContactQuery] = useState('');
  const [showExistingContactDropdown, setShowExistingContactDropdown] = useState(false);
  

  // Use contacts from Redux instead of local state
  useEffect(() => {
    if (open && contacts.length > 0) {
      const transformedCustomers = transformContactsToCustomers(contacts);
      setCustomers(transformedCustomers);
    }
  }, [open, contacts]);

  // Pre-select contact when modal opens with preSelectedContact
  useEffect(() => {
    if (open && preSelectedContact) {
      // Split the full name into first and last name
      const fullName = preSelectedContact.name || '';
      const nameParts = fullName.trim().split(' ');
      const firstNameValue = nameParts[0] || '';
      const lastNameValue = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';

      // Extract phone number and country code from preSelectedContact.phone
      let phoneNumber = preSelectedContact.phone || '';
      let detectedCountryCode = "+971"; // Default

      if (phoneNumber.startsWith('+')) {
        // Full E164 format, extract country code and local number
        const cleanPhone = phoneNumber.replace(/\D/g, '');
        const countryMatch = countryCodes.find(cc => cleanPhone.startsWith(cc.code.replace('+', '')));
        if (countryMatch) {
          detectedCountryCode = countryMatch.code;
          phoneNumber = cleanPhone.substring(countryMatch.code.replace('+', '').length);
        } else {
          // Default to UAE if no match
          phoneNumber = cleanPhone.replace(/^971/, '');
        }
      }

      // If phoneNumber is empty after extraction, try using wa_id as fallback
      if (!phoneNumber && preSelectedContact.wa_id) {
        let waPhone = preSelectedContact.wa_id;
        if (waPhone.startsWith('+')) {
          const cleanWa = waPhone.replace(/\D/g, '');
          const match = countryCodes.find(cc => cleanWa.startsWith(cc.code.replace('+', '')));
          if (match) {
            detectedCountryCode = match.code;
            phoneNumber = cleanWa.substring(match.code.replace('+', '').length);
          }
        }
      }

      setFirstName(firstNameValue);
      setLastName(lastNameValue);
      setPhone(phoneNumber);
      setCountryCode(detectedCountryCode);
    }
  }, [open, preSelectedContact]);

  // Try to find matching customer when customers are loaded
  useEffect(() => {
    if (open && preSelectedContact && customers.length > 0) {
      const matchingCustomer = customers.find(customer =>
        customer.phone_e164 === preSelectedContact.wa_id ||
        customer.wa_id === preSelectedContact.wa_id ||
        customer.phone === preSelectedContact.phone
      );
      if (matchingCustomer) {
        setSelectedCustomer(matchingCustomer);
        // Check if conversation already exists and user is assigned
        if (conversations && conversations.length > 0) {
          const existingConversation = conversations.find(conv =>
            conv.phone === matchingCustomer.phone_e164 || conv.phone === matchingCustomer.wa_id
          );
          if (existingConversation && existingConversation.assigned_to !== user?.id) {
            setCanSend(false);
          } else {
            setCanSend(true);
          }
        } else {
          setCanSend(true);
        }
      }
    }
  }, [open, preSelectedContact, customers, conversations, user?.id]);

   // Template status fix
  useEffect(() => {
    if (selectedCustomer) {
      getCustomerMessages(selectedCustomer?.id);
    } else {
      setMessages([])
    }
  }, [selectedCustomer]);

  // Transform contacts from Redux to customer format
  const transformContactsToCustomers = (contactsArray: any[]): Customer[] => {
    return contactsArray.map((contact: any) => {
      // Build full name from name and lastname
      const fullName = [contact.name, contact.lastname].filter(Boolean).join(' ') ||
                       `Contact ${contact.phone_e164 || contact.wa_id}`;

      return {
        id: contact.id || Date.now() + Math.random(),
        name: fullName,
        lastname: contact.lastname,
        phone: contact.phone_e164?.replace(/^\+?971/, '') || contact.wa_id?.replace(/^\+?971/, '') || '',
        phone_e164: contact.phone_e164 || `+${contact.wa_id}`,
        wa_id: contact.wa_id,
        blocked: contact.blocked,
        labels: contact.labels,
        locale: contact.locale,
        created_at: contact.created_at,
        updated_at: contact.updated_at
      };
    }).filter(customer => customer.phone); // Only filter by phone, keep all contacts
  };

  const getCustomerMessages = async (customerId) => {
    try {
      const response = await api.getContactMessages(customerId);
      
      setMessages(response?.data)
    } catch (error) {
      return [];
     }
  }

  const filteredExistingContacts = React.useMemo(() => {
    const query = existingContactQuery.trim().toLowerCase();
    if (!query) return customers.slice(0, 12);

    const qDigits = query.replace(/\D/g, '');
    return customers
      .filter((customer) => {
        const name = (customer.name || '').toLowerCase();
        const e164 = (customer.phone_e164 || '').toLowerCase();
        const local = (customer.phone || '').toLowerCase();
        const wa = (customer.wa_id || '').toLowerCase();

        if (name.includes(query) || e164.includes(query) || local.includes(query) || wa.includes(query)) {
          return true;
        }

        if (!qDigits) return false;
        return (
          customer.phone?.replace(/\D/g, '').includes(qDigits) ||
          customer.phone_e164?.replace(/\D/g, '').includes(qDigits) ||
          customer.wa_id?.replace(/\D/g, '').includes(qDigits)
        );
      })
      .slice(0, 12);
  }, [customers, existingContactQuery]);

  // Unified debounced search for both name and phone
  useEffect(() => {
    const hasFirstNameSearch = firstName.trim() && !selectedCustomer;
    const hasLastNameSearch = lastName.trim() && !selectedCustomer;
    const hasPhoneSearch = phone.trim() && !selectedCustomer;

    // Clear previous timeout
    if (searchTimeoutRef.current) {
      clearTimeout(searchTimeoutRef.current);
    }

    if ((hasFirstNameSearch || hasLastNameSearch || hasPhoneSearch) && customers.length > 0) {
      setIsSearching(true);

      // Debounce search by 300ms
      searchTimeoutRef.current = setTimeout(() => {
        let filtered: Customer[] = [];

        // Helper function to get name parts
        const getNameParts = (fullName: string) => {
          if (fullName.startsWith('Contact ')) return { first: '', last: '' };
          const parts = fullName.trim().split(' ');
          return {
            first: parts[0] || '',
            last: parts.slice(1).join(' ') || ''
          };
        };

        // Check if the entered phone number exists in contacts
        const phoneOnly = phone.replace(/\D/g, '');
        const phoneExistsInContacts = customers.some(customer => {
          const customerPhone = customer.phone.replace(/\D/g, '');
          const customerE164 = customer.phone_e164?.replace(/\D/g, '') || '';
          return customerPhone.includes(phoneOnly) || customerE164.includes(phoneOnly);
        });

        filtered = customers.filter(customer => {
          let matches = false;

          // Phone search - always allow if phone is entered
          if (hasPhoneSearch) {
            const customerPhone = customer.phone.replace(/\D/g, '');
            const customerE164 = customer.phone_e164?.replace(/\D/g, '') || '';
            matches = matches || (customerPhone.includes(phoneOnly) || customerE164.includes(phoneOnly));
          }

          // Name search - only allow if phone exists in contacts or no phone is entered
          if ((hasFirstNameSearch || hasLastNameSearch) && (!hasPhoneSearch || phoneExistsInContacts)) {
            // First name search
            if (hasFirstNameSearch) {
              const nameParts = getNameParts(customer.name);
              matches = matches || nameParts.first.toLowerCase().includes(firstName.toLowerCase());
            }

            // Last name search
            if (hasLastNameSearch) {
              const nameParts = getNameParts(customer.name);
              matches = matches || nameParts.last.toLowerCase().includes(lastName.toLowerCase());
            }
          }

          return matches;
        });

        // Sort results: prioritize based on search type
        filtered = filtered.sort((a, b) => {
          // Helper function to get name parts
          const getNameParts = (fullName: string) => {
            if (fullName.startsWith('Contact ')) return { first: '', last: '' };
            const parts = fullName.trim().split(' ');
            return {
              first: parts[0] || '',
              last: parts.slice(1).join(' ') || ''
            };
          };

          // Prioritize exact matches
          if (hasFirstNameSearch) {
            const aParts = getNameParts(a.name);
            const bParts = getNameParts(b.name);
            const aExact = aParts.first.toLowerCase() === firstName.toLowerCase();
            const bExact = bParts.first.toLowerCase() === firstName.toLowerCase();
            if (aExact && !bExact) return -1;
            if (!aExact && bExact) return 1;

            const aStarts = aParts.first.toLowerCase().startsWith(firstName.toLowerCase());
            const bStarts = bParts.first.toLowerCase().startsWith(firstName.toLowerCase());
            if (aStarts && !bStarts) return -1;
            if (!aStarts && bStarts) return 1;
          }

          if (hasLastNameSearch) {
            const aParts = getNameParts(a.name);
            const bParts = getNameParts(b.name);
            const aExact = aParts.last.toLowerCase() === lastName.toLowerCase();
            const bExact = bParts.last.toLowerCase() === lastName.toLowerCase();
            if (aExact && !bExact) return -1;
            if (!aExact && bExact) return 1;

            const aStarts = aParts.last.toLowerCase().startsWith(lastName.toLowerCase());
            const bStarts = bParts.last.toLowerCase().startsWith(lastName.toLowerCase());
            if (aStarts && !bStarts) return -1;
            if (!aStarts && bStarts) return 1;
          }

          if (hasPhoneSearch) {
            const phoneOnly = phone.replace(/\D/g, '');
            const aPhone = a.phone.replace(/\D/g, '');
            const bPhone = b.phone.replace(/\D/g, '');
            const aE164 = a.phone_e164?.replace(/\D/g, '') || '';
            const bE164 = b.phone_e164?.replace(/\D/g, '') || '';

            const aExact = aPhone === phoneOnly || aE164 === phoneOnly;
            const bExact = bPhone === phoneOnly || bE164 === phoneOnly;
            if (aExact && !bExact) return -1;
            if (!aExact && bExact) return 1;

            const aStarts = aPhone.startsWith(phoneOnly) || aE164.startsWith(phoneOnly);
            const bStarts = bPhone.startsWith(phoneOnly) || bE164.startsWith(phoneOnly);
            if (aStarts && !bStarts) return -1;
            if (!aStarts && bStarts) return 1;
          }

          // Alphabetical fallback
          return a.name.localeCompare(b.name);
        });

        setFilteredCustomers(filtered);
        setShowSearchDropdown(filtered.length > 0 && (hasFirstNameSearch || hasLastNameSearch || hasPhoneSearch));
        setSelectedIndex(-1); // Reset selection
        setIsSearching(false);
      }, 300);
    } else {
      setShowSearchDropdown(false);
      setIsSearching(false);
    }

    // Cleanup timeout on unmount
    return () => {
      if (searchTimeoutRef.current) {
        clearTimeout(searchTimeoutRef.current);
      }
    };
  }, [firstName, lastName, phone, countryCode, selectedCustomer, customers]);

  // Helper function to extract parameters from template content
  const extractTemplateParameters = (templateContent: string): string[] => {
    return extractParameterNames(templateContent);
  };

  // Auto-fill template parameters based on available data
  const autoFillParameters = (paramNames: string[], customerName: string, phoneNumber: string, selectedCustomer?: Customer) => {
    const autoFilledParams: Record<string, string> = {};

    paramNames.forEach(param => {
      const paramUpper = param.toUpperCase();

      // Auto-fill based on parameter name patterns
      if (paramUpper.includes('NAME') || paramUpper === 'CUSTOMER' || paramUpper === 'CLIENT') {
        autoFilledParams[param] = customerName;
      } else if (paramUpper.includes('PHONE') || paramUpper.includes('NUMBER') || paramUpper.includes('MOBILE')) {
        autoFilledParams[param] = `${countryCode}${phoneNumber}`;
      } else if (paramUpper.includes('FIRST') && customerName) {
        // Extract first name - prefer the original name field if available
        if (selectedCustomer && selectedCustomer.name && !selectedCustomer.lastname) {
          autoFilledParams[param] = selectedCustomer.name;
        } else {
          autoFilledParams[param] = customerName.split(' ')[0];
        }
      } else if (paramUpper.includes('LAST') && customerName) {
        // Use lastname field if available, otherwise extract from full name
        if (selectedCustomer && selectedCustomer.lastname) {
          autoFilledParams[param] = selectedCustomer.lastname;
        } else {
          const nameParts = customerName.split(' ');
          autoFilledParams[param] = nameParts.length > 1 ? nameParts[nameParts.length - 1] : '';
        }
      } else {
        // Default to empty for unknown parameters
        autoFilledParams[param] = "";
      }
    });

    return autoFilledParams;
  };

  // Template selection handler
  const handleTemplateSelect = (templateId: string) => {
    const id = templateId ? Number(templateId) : null;
    setSelectedTemplate(id);
    setButtonValues({}); // Reset button values when selecting a new template

    const template = templates.find(t => t.id === id);
    if (template && template.template) {
      // Extract parameters from template content
      const params = extractTemplateParameters(template.template);

      // Prepare custom mapping from input_map for positional parameters
      const customMapping: Record<string, string> = {};
      if (Array.isArray(template.input_map)) {
        template.input_map.forEach((mappedName, index) => {
          customMapping[(index + 1).toString()] = mappedName;
        });
      }

      // Auto-fill parameters with current data
      const customerName = getFullCustomerName();
      const customerPhone = phone;
      const agentName = user?.name || 'Agent';
      let firstName = '';
      let lastName = '';
      if (customerName) {
        const nameParts = customerName.trim().split(' ');
        firstName = nameParts[0] || '';
        lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
      }

      const autoFilledParams: Record<string, string> = {};
      params.forEach(paramKey => {
        const key = paramKey.toLowerCase();

        // Handle positional parameters ({{1}}, {{2}}, etc.) using input_map if available
        if (/^\d+$/.test(key)) {
          const position = parseInt(key);
          const mappedName = customMapping[paramKey];

          if (mappedName) {
            // Use input_map to determine what to auto-fill
            const mappedKey = mappedName.toLowerCase();
            if (mappedKey === 'customer_name') {
              autoFilledParams[paramKey] = customerName;
            } else if (mappedKey === 'agent_name') {
              autoFilledParams[paramKey] = agentName;
            } else if (mappedKey === 'customer_phone') {
              autoFilledParams[paramKey] = `${countryCode}${customerPhone}`;
            } else if (mappedKey === 'first_name') {
              autoFilledParams[paramKey] = firstName;
            } else if (mappedKey === 'last_name') {
              autoFilledParams[paramKey] = lastName;
            } else if (mappedKey === 'date') {
              autoFilledParams[paramKey] = new Date().toLocaleDateString();
            } else if (mappedKey === 'time') {
              autoFilledParams[paramKey] = new Date().toLocaleTimeString();
            } else if (mappedKey === 'company' || mappedKey === 'store') {
              autoFilledParams[paramKey] = 'Your Company';
            } else {
              // For other mapped names, leave empty for user input
              autoFilledParams[paramKey] = '';
            }
          } else {
            // Fallback to default positional logic if no input_map
            switch (position) {
              case 1:
                autoFilledParams[paramKey] = customerName;
                break;
              case 2:
                autoFilledParams[paramKey] = ''; // Amount - leave empty for user input
                break;
              case 3:
                autoFilledParams[paramKey] = agentName;
                break;
              case 4:
                autoFilledParams[paramKey] = `${countryCode}${customerPhone}`;
                break;
              case 5:
                autoFilledParams[paramKey] = new Date().toLocaleDateString();
                break;
              case 6:
                autoFilledParams[paramKey] = ''; // Order ID - leave empty for user input
                break;
              case 7:
                autoFilledParams[paramKey] = ''; // Product - leave empty for user input
                break;
              case 8:
                autoFilledParams[paramKey] = ''; // Address - leave empty for user input
                break;
              case 9:
                autoFilledParams[paramKey] = ''; // Status - leave empty for user input
                break;
              case 10:
                autoFilledParams[paramKey] = 'Your Company';
                break;
              default:
                autoFilledParams[paramKey] = '';
            }
          }
        }
        // Handle named parameters (legacy support)
        else {
          // Agent name parameters (check for 'agent' first to avoid conflicts)
          if (key.includes('agent')) {
            autoFilledParams[paramKey] = agentName;
          }
          // Customer name parameters (more specific matching)
          else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
            autoFilledParams[paramKey] = customerName;
          }
          // First name variations
          else if (key === 'firstname' || key === 'first_name' || key === 'first') {
            autoFilledParams[paramKey] = firstName;
          }
          // Last name variations
          else if (key === 'lastname' || key === 'last_name' || key === 'last') {
            autoFilledParams[paramKey] = lastName;
          }
          // Phone-related parameters
          else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
            autoFilledParams[paramKey] = `${countryCode}${customerPhone}`;
          }
          // Date/time parameters
          else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
            autoFilledParams[paramKey] = new Date().toLocaleDateString();
          }
          else if (key.includes('time')) {
            autoFilledParams[paramKey] = new Date().toLocaleTimeString();
          }
          // Default to empty for unknown parameters
          else {
            autoFilledParams[paramKey] = '';
          }
        }
      });

      setTemplateParams(autoFilledParams);
    } else {
      setTemplateParams({});
    }
  };

  // Customer selection handlers
  const handleCustomerSelect = (customer: Customer) => {
    setSelectedCustomer(customer);
      // Split full name into first and last name only if it's not a placeholder contact
  if (!customer.name.startsWith('Contact ')) {
    const nameParts = (customer.name || '').trim().split(' ');
    setFirstName(nameParts[0] || '');
    setLastName(customer.lastname || nameParts.slice(1).join(' '));
  } else {
    // For contacts without names, leave firstname and lastname empty
    setFirstName('');
    setLastName('');
  }

    
    // Extract phone number and determine country code from phone_e164
    let phoneNumber = customer.phone;
    let detectedCountryCode = "+971"; // default
    
    if (customer.phone_e164) {
      // phone_e164 format: "971502056544" or "+971502056544"
      const e164Clean = customer.phone_e164.replace(/\D/g, '');
      const countryMatch = countryCodes.find(cc => e164Clean.startsWith(cc.code.replace('+', '')));
      if (countryMatch) {
        detectedCountryCode = countryMatch.code;
        phoneNumber = e164Clean.substring(countryMatch.code.replace('+', '').length);
      } else {
        // Default to UAE and remove 971 prefix if present
        phoneNumber = e164Clean.replace(/^971/, '');
      }
    }
    
    setPhone(phoneNumber);
    setCountryCode(detectedCountryCode);
    setExistingContactQuery(
      `${customer.name.startsWith('Contact ') ? 'Unnamed Contact' : customer.name} • ${customer.phone_e164 || `+971${customer.phone}`}`
    );

    // Check if conversation already exists and user is assigned
    if (conversations && conversations.length > 0) {
      const existingConversation = conversations.find(conv =>
        conv.phone === customer.phone_e164 || conv.phone === customer.wa_id
      );
      if (existingConversation && existingConversation.assigned_to !== user?.id) {
        setCanSend(false);
      } else {
        setCanSend(true);
      }
    } else {
      setCanSend(true);
    }

    // Auto-update template parameters with selected customer data
    if (selectedTemplate && Object.keys(templateParams).length > 0) {
      const paramNames = Object.keys(templateParams);
      const customerName = customer.name;
      const customerPhone = phoneNumber;
      const agentName = user?.name || 'Agent';
      let firstName = '';
      let lastName = '';
      if (customerName) {
        const nameParts = customerName.trim().split(' ');
        firstName = nameParts[0] || '';
        lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
      }

      const updatedParams: Record<string, string> = {};
      paramNames.forEach(paramKey => {
        const key = paramKey.toLowerCase();
        // Agent name parameters (check for 'agent' first to avoid conflicts)
        if (key.includes('agent')) {
          updatedParams[paramKey] = agentName;
        }
        // Customer name parameters (more specific matching)
        else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
          updatedParams[paramKey] = customerName;
        }
        // First name variations
        else if (key === 'firstname' || key === 'first_name' || key === 'first') {
          updatedParams[paramKey] = firstName;
        }
        // Last name variations
        else if (key === 'lastname' || key === 'last_name' || key === 'last') {
          updatedParams[paramKey] = lastName;
        }
        // Phone-related parameters
        else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
          updatedParams[paramKey] = `${countryCode}${customerPhone}`;
        }
        // Date/time parameters
        else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
          updatedParams[paramKey] = new Date().toLocaleDateString();
        }
        else if (key.includes('time')) {
          updatedParams[paramKey] = new Date().toLocaleTimeString();
        }
        // Default to empty for unknown parameters
        else {
          updatedParams[paramKey] = '';
        }
      });

      setTemplateParams(updatedParams);
    }
    
    setShowSearchDropdown(false);
    setShowExistingContactDropdown(false);
  };

  // Keyboard navigation handler
  const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (!showSearchDropdown || filteredCustomers.length === 0) return;

    switch (e.key) {
      case 'ArrowDown':
        e.preventDefault();
        setSelectedIndex(prev =>
          prev < filteredCustomers.length - 1 ? prev + 1 : prev
        );
        break;
      case 'ArrowUp':
        e.preventDefault();
        setSelectedIndex(prev => prev > 0 ? prev - 1 : -1);
        break;
      case 'Enter':
        e.preventDefault();
        if (selectedIndex >= 0 && selectedIndex < filteredCustomers.length) {
          handleCustomerSelect(filteredCustomers[selectedIndex]);
        }
        break;
      case 'Escape':
        e.preventDefault();
        setShowSearchDropdown(false);
        setSelectedIndex(-1);
        break;
    }
  };

  // Form input handlers
  const handleFirstNameChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const newFirstName = e.target.value;
    setFirstName(newFirstName);

    // If clearing firstname, clear all fields to prevent populated look
    if (!newFirstName.trim()) {
      setPhone("");
      setLastName("");
      setSelectedCustomer(null);
      setSelectedTemplate(null);
      setTemplateParams({});
      setShowSearchDropdown(false);
    } else {
      setSelectedCustomer(null); // Clear selected customer when manually typing

      // Auto-update template parameters when name changes
      if (selectedTemplate && Object.keys(templateParams).length > 0) {
        const paramNames = Object.keys(templateParams);
        const customerName = getFullCustomerName();
        const customerPhone = phone;
        const agentName = user?.name || 'Agent';
        let firstName = '';
        let lastName = '';
        if (customerName) {
          const nameParts = customerName.trim().split(' ');
          firstName = nameParts[0] || '';
          lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
        }

        const updatedParams: Record<string, string> = {};
        paramNames.forEach(paramKey => {
          const key = paramKey.toLowerCase();
          // Agent name parameters (check for 'agent' first to avoid conflicts)
          if (key.includes('agent')) {
            updatedParams[paramKey] = agentName;
          }
          // Customer name parameters (more specific matching)
          else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
            updatedParams[paramKey] = customerName;
          }
          // First name variations
          else if (key === 'firstname' || key === 'first_name' || key === 'first') {
            updatedParams[paramKey] = firstName;
          }
          // Last name variations
          else if (key === 'lastname' || key === 'last_name' || key === 'last') {
            updatedParams[paramKey] = lastName;
          }
          // Phone-related parameters
          else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
            updatedParams[paramKey] = `${countryCode}${customerPhone}`;
          }
          // Date/time parameters
          else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
            updatedParams[paramKey] = new Date().toLocaleDateString();
          }
          else if (key.includes('time')) {
            updatedParams[paramKey] = new Date().toLocaleTimeString();
          }
          // Preserve manually edited parameters
          else {
            updatedParams[paramKey] = templateParams[paramKey] || '';
          }
        });

        // Preserve any manually edited parameters by only updating empty ones or name-related ones
        const preservedParams = { ...templateParams };
        Object.keys(updatedParams).forEach(paramName => {
          if (!preservedParams[paramName] || paramName.toLowerCase().includes('name')) {
            preservedParams[paramName] = updatedParams[paramName];
          }
        });
        setTemplateParams(preservedParams);
      }
    }
  };

  const handleLastNameChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const newLastName = e.target.value;
    setLastName(newLastName);

    // If clearing lastname, clear selected customer and close dropdowns
    if (!newLastName.trim()) {
      setSelectedCustomer(null);
      setShowSearchDropdown(false);
    } else {
      setSelectedCustomer(null); // Clear selected customer when manually typing

      // Auto-update template parameters when name changes
      if (selectedTemplate && Object.keys(templateParams).length > 0) {
        const paramNames = Object.keys(templateParams);
        const customerName = getFullCustomerName();
        const customerPhone = phone;
        const agentName = user?.name || 'Agent';
        let firstName = '';
        let lastName = '';
        if (customerName) {
          const nameParts = customerName.trim().split(' ');
          firstName = nameParts[0] || '';
          lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
        }

        const updatedParams: Record<string, string> = {};
        paramNames.forEach(paramKey => {
          const key = paramKey.toLowerCase();

          // Handle positional parameters ({{1}}, {{2}}, etc.)
          if (/^\d+$/.test(key)) {
            const position = parseInt(key);
            switch (position) {
              case 1:
                updatedParams[paramKey] = customerName;
                break;
              case 2:
                updatedParams[paramKey] = templateParams[paramKey] || ''; // Preserve user input for amount
                break;
              case 3:
                updatedParams[paramKey] = agentName;
                break;
              case 4:
                updatedParams[paramKey] = `${countryCode}${customerPhone}`;
                break;
              case 5:
                updatedParams[paramKey] = new Date().toLocaleDateString();
                break;
              case 6:
                updatedParams[paramKey] = templateParams[paramKey] || ''; // Preserve user input for order ID
                break;
              case 7:
                updatedParams[paramKey] = templateParams[paramKey] || ''; // Preserve user input for product
                break;
              case 8:
                updatedParams[paramKey] = templateParams[paramKey] || ''; // Preserve user input for address
                break;
              case 9:
                updatedParams[paramKey] = templateParams[paramKey] || ''; // Preserve user input for status
                break;
              case 10:
                updatedParams[paramKey] = 'Your Company';
                break;
              default:
                updatedParams[paramKey] = templateParams[paramKey] || '';
            }
          }
          // Handle named parameters (legacy support)
          else {
            // Agent name parameters (check for 'agent' first to avoid conflicts)
            if (key.includes('agent')) {
              updatedParams[paramKey] = agentName;
            }
            // Customer name parameters (more specific matching)
            else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
              updatedParams[paramKey] = customerName;
            }
            // First name variations
            else if (key === 'firstname' || key === 'first_name' || key === 'first') {
              updatedParams[paramKey] = firstName;
            }
            // Last name variations
            else if (key === 'lastname' || key === 'last_name' || key === 'last') {
              updatedParams[paramKey] = lastName;
            }
            // Phone-related parameters
            else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
              updatedParams[paramKey] = `${countryCode}${customerPhone}`;
            }
            // Date/time parameters
            else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
              updatedParams[paramKey] = new Date().toLocaleDateString();
            }
            else if (key.includes('time')) {
              updatedParams[paramKey] = new Date().toLocaleTimeString();
            }
            // Preserve manually edited parameters
            else {
              updatedParams[paramKey] = templateParams[paramKey] || '';
            }
          }
        });

        // Preserve any manually edited parameters by only updating empty ones or name-related ones
        const preservedParams = { ...templateParams };
        Object.keys(updatedParams).forEach(paramName => {
          if (!preservedParams[paramName] || paramName.toLowerCase().includes('name')) {
            preservedParams[paramName] = updatedParams[paramName];
          }
        });
        setTemplateParams(preservedParams);
      }
    }
  };

  const handlePhoneChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    let value = e.target.value.replace(/\D/g, ''); // Only allow digits

    // For UAE numbers, enforce rules
    if (countryCode === '+971') {
      // Prevent starting with 0
      if (value.startsWith('0')) {
        value = value.substring(1);
      }
      // Limit to 9 digits
      if (value.length > 9) {
        value = value.substring(0, 9);
      }
    }

    setPhone(value);
    
    // Auto-update template parameters when phone changes
    if (selectedTemplate && Object.keys(templateParams).length > 0) {
      const paramNames = Object.keys(templateParams);
      const customerName = getFullCustomerName();
      const customerPhone = value;
      const agentName = user?.name || 'Agent';
      let firstName = '';
      let lastName = '';
      if (customerName) {
        const nameParts = customerName.trim().split(' ');
        firstName = nameParts[0] || '';
        lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';
      }

      const updatedParams: Record<string, string> = {};
      paramNames.forEach(paramKey => {
        const key = paramKey.toLowerCase();
        // Agent name parameters (check for 'agent' first to avoid conflicts)
        if (key.includes('agent')) {
          updatedParams[paramKey] = agentName;
        }
        // Customer name parameters (more specific matching)
        else if ((key.includes('customer') && key.includes('name')) || key === 'name' || key === 'client' || key === 'user') {
          updatedParams[paramKey] = customerName;
        }
        // First name variations
        else if (key === 'firstname' || key === 'first_name' || key === 'first') {
          updatedParams[paramKey] = firstName;
        }
        // Last name variations
        else if (key === 'lastname' || key === 'last_name' || key === 'last') {
          updatedParams[paramKey] = lastName;
        }
        // Phone-related parameters
        else if (key.includes('phone') || key.includes('number') || key.includes('mobile') || key === 'tel' || key === 'telephone') {
          updatedParams[paramKey] = `${countryCode}${customerPhone}`;
        }
        // Date/time parameters
        else if (key.includes('date') || key === 'datetime' || key === 'delivery_date' || key === 'appointment') {
          updatedParams[paramKey] = new Date().toLocaleDateString();
        }
        else if (key.includes('time')) {
          updatedParams[paramKey] = new Date().toLocaleTimeString();
        }
        // Preserve manually edited parameters
        else {
          updatedParams[paramKey] = templateParams[paramKey] || '';
        }
      });

      // Preserve manually edited parameters, only update phone-related ones
      const preservedParams = { ...templateParams };
      Object.keys(updatedParams).forEach(paramName => {
        const paramUpper = paramName.toUpperCase();
        // Auto-update if it's a phone-related parameter
        if (paramUpper.includes('PHONE') ||
            paramUpper.includes('NUMBER') ||
            paramUpper.includes('MOBILE')) {
          preservedParams[paramName] = updatedParams[paramName];
        }
      });

      setTemplateParams(preservedParams);
    }
    
    if (selectedCustomer) {
      setSelectedCustomer(null);
      setFirstName('');
      setLastName('');
    }
  };

  // Parameter management
  const setParam = (paramName: string, value: string) => {
    setTemplateParams(prev => ({
      ...prev,
      [paramName]: value
    }));
  };

  // Reset form
  const resetForm = () => {
    setPhone("");
    setFirstName("");
    setLastName("");
    setCountryCode("+971");
    setSelectedTemplate(null);
    setTemplateParams({});
    setButtonValues({});
    setSelectedCustomer(null);
    setExistingContactQuery("");
    setShowExistingContactDropdown(false);
    setShowSearchDropdown(false);
    setBusy(false);
    setCanSend(true);
  };

  // Submit handler
  const handleCreate = async () => {
    const phoneNumber = phone.trim();
    const firstNameTrimmed = firstName.trim();
    const lastNameTrimmed = lastName.trim();
    
    if (!phoneNumber || !firstNameTrimmed || !selectedTemplate) {
      toast({
        title: "Missing Information",
        description: "Please fill in phone number, first name, and select a template.",
        variant: "destructive"
      });
      return;
    }

    const template = templates.find(t => t.id === selectedTemplate);
    if (!template) {
      toast({
        title: "Invalid Template",
        description: "Please select a valid template.",
        variant: "destructive"
      });
      return;
    }

    // Check if template can be sent (24-hour restriction)
    if (!isTemplateSendable(selectedTemplate.toString())) {
      toast({
        title: "Template Restricted",
        description: "This template cannot be sent again within 24 hours unless the customer has replied.",
        variant: "destructive"
      });
      return;
    }

    // Validate parameters - prevent sending if any parameters are empty
    const templateParamNames = Object.keys(templateParams);
    const emptyParams = templateParamNames.filter(paramName => !templateParams[paramName] || templateParams[paramName].trim() === '');

    if (templateParamNames.length > 0 && emptyParams.length > 0) {
      // Get parameter names from input_map if available
      const template = templates.find(t => t.id === selectedTemplate);
      const inputMap = template?.input_map || template?.core_json?.input_map;
      const displayParamNames = emptyParams.map(paramName => {
        if (Array.isArray(inputMap)) {
          const paramIndex = templateParamNames.indexOf(paramName);
          if (paramIndex !== -1 && inputMap[paramIndex]) {
            return inputMap[paramIndex];
          }
        }
        return paramName;
      });

      toast({
        title: "Missing Parameters",
        description: `Please fill in the following required parameters: ${displayParamNames.join(', ')}`,
        variant: "destructive"
      });
      return;
    }

    // Validate button parameters - prevent sending if any button parameters are empty
    if (template?.button_params && template.button_params.length > 0) {
      const emptyButtonParams = template.button_params.filter(param => {
        const label = param.label || param.text || `Button ${template.button_params.indexOf(param) + 1}`;
        return !buttonValues[label] || buttonValues[label].trim() === '';
      });

      if (emptyButtonParams.length > 0) {
        const emptyLabels = emptyButtonParams.map(param =>
          param.label || param.text || `Button ${template.button_params.indexOf(param) + 1}`
        ).join(', ');

        toast({
          title: "Missing Button Parameters",
          description: `Please fill in the following button parameters: ${emptyLabels}`,
          variant: "destructive"
        });
        return;
      }
    }

    // Convert parameters to the format expected by the API
    const params = templateParamNames.length > 0 ? 
      templateParamNames.map(paramName => templateParams[paramName].trim()) : 
      undefined;

    const fullPhone = countryCode + phoneNumber;
    
    try {
      setBusy(true);
      
      // Send template with all data in one call - no separate contact upsert
      let payload: any = {
        body: getPreviewMessage(),
        to: fullPhone,
        template_id: selectedTemplate,
        name: firstNameTrimmed, // Send first name as name
        ...(lastNameTrimmed ? { lastname: lastNameTrimmed } : {}), // Only include lastname if it has content
        ...(params && params.length > 0 ? { params } : {})
      };

      if (buttonValues && Object.keys(buttonValues).length > 0) {
        const buttonValueArray = Object.keys(buttonValues).map(label => {
          const value = buttonValues[label];
          // Special handling for payment_link template
          if (template?.name === 'payment_link') {
            const urlMatch = value.match(/\/([^\/]+)$/);
            return urlMatch ? urlMatch[1] : value;
          }
          return getParameterFallback(label, value, template?.parameter_mapping || template?.custom_mapping);
        });
        payload.button_params = {
          "0": String(buttonValueArray[0] ?? null)
        };
      }
      
      
      const templateResponse = await api.sendTemplate(payload);

      // Success!
      toast({
        title: "🎉 Template Sent Successfully!",
        description: `Message sent to ${getFullCustomerName()} (${fullPhone}). Opening conversation...`,
        duration: 5000,
        className: "border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300"
      });

      onSent?.(fullPhone);

      // Select the new conversation if available
      const conversationId = templateResponse?.data?.conversation_id || templateResponse?.data?.id;
      if (conversationId) {
        setSelectedConversation(conversationId);
      }

      resetForm();
      onClose();
      
    } catch (error: any) {
      
      toast({
        title: "Send Failed",
        description: error.response?.data?.message || "Failed to send template. Please try again.",
        variant: "destructive"
      });
    } finally {
      setBusy(false);
    }
  };

  const handleClose = () => {
    resetForm();
    onClose();
  };

  // Get current template for preview
  const currentTemplate = templates.find(t => t.id === selectedTemplate);
  
  // Generate preview message with parameters replaced
  const getPreviewMessage = () => {
    if (!currentTemplate || !currentTemplate.template) {
      return "Select a template to see preview";
    }

    let preview = currentTemplate.template;

    // Replace HTML breaks with actual line breaks for preview
    preview = preview.replace(/<br\s*\/?>/gi, '\n').replace(/\r\n/g, '\n');

    // Replace parameters with user input or show placeholder
    const finalMessage = replaceTemplateParameters(preview, Object.values(templateParams));

    return finalMessage;
  };
  
  // Get list of parameters from current template
  const getTemplateParameters = (): string[] => {
    if (!currentTemplate || !currentTemplate.template) return [];
    return extractTemplateParameters(currentTemplate.template);
  };

   // Template status fix
  const isTemplateSendable = (template_id: string) => {
    const now = new Date();
    const twentyFourHoursAgo = new Date(now.getTime() - 24 * 60 * 60 * 1000);

    // Check and prevent sending if the user has responsed within last 24 hours.
    const customerResponses = messages?.some(m => m?.direction === 'in' && new Date(m.created_at) >= twentyFourHoursAgo);

    // Check and prevent sending if the same template has been sent within last 24 hours.
    const templateAlreadySent = messages?.some(m =>
      m.type === 'template' && String(m?.metadata?.template_id) === String(template_id) &&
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

  const handleButtonParameterChange = (label, value) => {
    setButtonValues(prev => ({
      ...prev,
      [label]: value,
    }));
  };

  return (
    <Dialog open={open} onOpenChange={handleClose}>
      <DialogContent className="sm:max-w-md max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2 text-lg">
            <MessageSquare className="w-5 h-5 text-primary" />
            {tr("New Conversation")}
          </DialogTitle>
          <DialogDescription>
            Start a conversation with a customer using a template
          </DialogDescription>
        </DialogHeader>
        
        <div className="space-y-4">
          {/* Existing Contact Autocomplete */}
          <div className="space-y-2 relative">
            <Label htmlFor="existing-contact" className="text-sm font-medium">
              Existing Contact
              {contactsLoading && <span className="text-xs text-muted-foreground ml-2">{tr("(Loading contacts...)")}</span>}
            </Label>
            <div className="relative">
              <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-muted-foreground" />
              <Input
                id="existing-contact"
                placeholder="Search name or phone..."
                value={existingContactQuery}
                onChange={(e) => {
                  setExistingContactQuery(e.target.value);
                  setShowExistingContactDropdown(true);
                }}
                onFocus={() => setShowExistingContactDropdown(true)}
                onBlur={() => setTimeout(() => setShowExistingContactDropdown(false), 120)}
                className="pl-10"
                autoComplete="off"
                disabled={contactsLoading}
              />
            </div>
            {showExistingContactDropdown && (
              <div className="absolute top-full left-0 right-0 mt-1 bg-popover border border-border rounded-md shadow-lg z-50 max-h-44 overflow-y-auto custom-scrollbar">
                {filteredExistingContacts.length === 0 ? (
                  <div className="px-3 py-3 text-sm text-muted-foreground text-center">{tr("No contacts found")}</div>
                ) : (
                  filteredExistingContacts.map((customer) => (
                    <button
                      key={customer.id}
                      type="button"
                      className="w-full text-left px-3 py-2 hover:bg-accent flex items-center justify-between"
                      onMouseDown={(e) => e.preventDefault()}
                      onClick={() => handleCustomerSelect(customer)}
                    >
                      <div className="min-w-0">
                        <div className="font-medium text-sm truncate">
                          {customer.name.startsWith('Contact ') ? 'Unnamed Contact' : customer.name}
                        </div>
                        <div className="text-xs text-muted-foreground truncate">
                          {customer.phone_e164 || `+971${customer.phone}`}
                        </div>
                      </div>
                      {selectedCustomer?.id === customer.id && <span className="text-xs text-primary">{tr("Selected")}</span>}
                    </button>
                  ))
                )}
              </div>
            )}
          </div>

          {/* Phone Number with Country Code */}
          <div className="space-y-2">
            <Label htmlFor="phone" className="text-sm font-medium">{tr("Phone Number")}</Label>
            <div className="flex gap-2">
              {/* Country Code Selector */}
              <Select value={countryCode} onValueChange={setCountryCode}>
                <SelectTrigger className="w-28">
                  <SelectValue>
                    <div className="flex items-center gap-2">
                      <ReactCountryFlag
                        countryCode={countryCodes.find(c => c.code === countryCode)?.country || 'AE'}
                        svg
                        style={{ width: '16px', height: '12px' }}
                      />
                      <span className="text-sm">{countryCode}</span>
                    </div>
                  </SelectValue>
                </SelectTrigger>
                <SelectContent>
                  {countryCodes.map((country) => (
                    <SelectItem key={country.code} value={country.code}>
                      <div className="flex items-center gap-2">
                        <ReactCountryFlag
                          countryCode={country.country}
                          svg
                          style={{ width: '16px', height: '12px' }}
                        />
                        <span>{country.code}</span>
                        <span className="text-muted-foreground text-xs">{country.name}</span>
                      </div>
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
              
              {/* Phone Input */}
              <div className="relative flex-1">
                <Phone className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-muted-foreground" />
                <Input
                  id="phone"
                  placeholder="50 XXX XXXX"
                  value={phone}
                  onChange={handlePhoneChange}
                  onKeyDown={handleKeyDown}
                  className="pl-10"
                  autoComplete="off"
                  maxLength={countryCode === '+971' ? 9 : undefined}
                />
              </div>
            </div>
            {selectedCustomer && (
              <p className="text-xs text-muted-foreground">
                {tr("Auto-filled from existing customer")}
              </p>
            )}
            {selectedCustomer && !canSend && (
              <p className="text-xs text-red-600">
                This conversation is assigned to another agent. You cannot send templates to it.
              </p>
            )}
          </div>

          {/* Customer Name with Auto-search */}
          <div className="space-y-2 relative">
            <Label className="text-sm font-medium">
              Customer Name
              {contactsLoading && <span className="text-xs text-muted-foreground ml-2">{tr("(Loading contacts...)")}</span>}
            </Label>
            <div className="flex gap-2">
              <div className="relative flex-1">
                <User className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-muted-foreground z-10" />
                <Input
                  id="firstName"
                  placeholder={tr("First Name")}
                  value={firstName}
                  onChange={handleFirstNameChange}
                  onKeyDown={handleKeyDown}
                  className="pl-10"
                  autoComplete="off"
                  disabled={contactsLoading}
                />
              </div>
              <div className="relative flex-1">
                <Input
                  id="lastName"
                  placeholder={tr("Last Name")}
                  value={lastName}
                  onChange={handleLastNameChange}
                  onKeyDown={handleKeyDown}
                  autoComplete="off"
                  disabled={contactsLoading}
                />
              </div>
            </div>
            
            {/* Unified Search Dropdown */}
            {showSearchDropdown && (
              <div className="absolute top-full left-0 right-0 mt-1 bg-popover border border-border rounded-md shadow-lg z-50 max-h-40 overflow-y-auto custom-scrollbar">
                <div className="flex justify-between items-center px-3 py-2 border-b border-border">
                  <span className="text-sm font-medium">Search Results</span>
                  <X className="w-4 h-4 cursor-pointer hover:text-destructive" onClick={() => setShowSearchDropdown(false)} />
                </div>
                {isSearching ? (
                  <div className="px-3 py-4 text-center text-sm text-muted-foreground">
                    Searching...
                  </div>
                ) : filteredCustomers.length === 0 ? (
                  <div className="px-3 py-4 text-center text-sm text-muted-foreground">
                    {tr("No contacts found")}
                  </div>
                ) : (
                  filteredCustomers.map((customer, index) => (
                    <div
                      key={customer.id}
                      onClick={() => handleCustomerSelect(customer)}
                      className={`px-3 py-2 cursor-pointer flex items-center justify-between ${
                        index === selectedIndex
                          ? 'bg-accent border-l-2 border-primary'
                          : 'hover:bg-accent'
                      }`}
                    >
                      <div>
                        <div className="font-medium text-sm">
                          {customer.name.startsWith('Contact ') ?
                            <span className="text-muted-foreground">{highlightMatch(customer.name, firstName.trim() ? firstName : lastName.trim() ? lastName : '')}</span> :
                            <span>{highlightMatch(customer.name, firstName.trim() ? firstName : lastName.trim() ? lastName : '')}</span>
                          }
                        </div>
                        <div className="text-xs text-muted-foreground">
                          {highlightMatch(customer.phone_e164 || `+971${customer.phone}`, phone.trim() ? phone.replace(/\D/g, '') : '')}
                        </div>
                      </div>
                      <div className="text-xs text-primary">
                        {customer.name.startsWith('Contact ') ? 'No Name' : 'Existing'}
                      </div>
                    </div>
                  ))
                )}
                </div>
              )}
            </div>
            {selectedCustomer && (
              <p className="text-xs text-muted-foreground">
                {tr("Auto-filled from existing customer")}
              </p>
            )}
          </div>

          {/* Template Selection */}
          <div className="space-y-2">
            <Label className="text-sm font-medium">{tr("Template")}</Label>
            <Select value={selectedTemplate?.toString() || ""} onValueChange={handleTemplateSelect}>
              <SelectTrigger className="w-full">
                <SelectValue>
                  <div className="flex items-center gap-2">
                    <MessageSquare className="w-4 h-4 text-muted-foreground" />
                    <span>{currentTemplate?.name || "Select a template"}</span>
                  </div>
                </SelectValue>
              </SelectTrigger>
              <SelectContent className="w-full">
                {templates.map((template) => {
                  const canSend = isTemplateSendable(template.id.toString());
                  const timeRemaining = getTemplateTimeRemaining(template.id.toString());
                  return (
                    <SelectItem
                      key={template.id}
                      value={template.id.toString()}
                      disabled={!canSend}
                      className={`cursor-pointer ${!canSend ? 'opacity-50' : ''}`}
                    >
                      <div className="flex flex-col items-start gap-1 py-1">
                        <div className={`font-medium text-sm ${!canSend ? 'text-gray-500' : ''}`}>
                          {template.name}
                          {!canSend && timeRemaining && (
                            <span className="ml-2 text-xs text-red-500 font-normal">
                              ({timeRemaining.hours}h {timeRemaining.minutes}m remaining)
                            </span>
                          )}
                        </div>
                        <div className="text-xs text-muted-foreground">
                          {template.language}
                        </div>
                      </div>
                    </SelectItem>
                  );
                })}
              </SelectContent>
            </Select>
          </div>

          {/* Template Parameters */}
          {(() => {
            const templateParameters = getTemplateParameters();
            return templateParameters.length > 0 && (
              <div className="space-y-2">
                <Label className="text-sm font-medium">
                  {tr("Parameters")}
                </Label>
                <div className="space-y-3">
                  {templateParameters.map((paramName) => {
                    const isAutoFilled = templateParams[paramName] &&
                      (getFullCustomerName() || phone) &&
                      (paramName.toLowerCase().includes('name') ||
                       paramName.toLowerCase().includes('phone') ||
                       paramName.toLowerCase().includes('customer') ||
                       paramName.toLowerCase().includes('client') ||
                       paramName.toLowerCase().includes('first') ||
                       paramName.toLowerCase().includes('last') ||
                       paramName.toLowerCase().includes('mobile') ||
                       paramName.toLowerCase().includes('number') ||
                       paramName.toLowerCase().includes('agent') ||
                       paramName.toLowerCase().includes('date') ||
                       paramName.toLowerCase().includes('time') ||
                       /^\d+$/.test(paramName.toLowerCase())); // Check if it's a positional parameter

                    return (
                      <div key={paramName} className="space-y-1">
                        <Label className="text-xs font-medium">
                          {getParameterDescription(paramName, currentTemplate?.parameter_mapping || currentTemplate?.custom_mapping || (Array.isArray(currentTemplate?.input_map) ? currentTemplate.input_map.reduce((acc, val, idx) => ({ ...acc, [getTemplateParameters()[idx]]: val }), {}) : {}))}
                        </Label>
                        <Input
                          placeholder={`Enter ${getParameterDescription(paramName, currentTemplate?.parameter_mapping || currentTemplate?.custom_mapping || (Array.isArray(currentTemplate?.input_map) ? currentTemplate.input_map.reduce((acc, val, idx) => ({ ...acc, [getTemplateParameters()[idx]]: val }), {}) : {})).toLowerCase()}`}
                          value={templateParams[paramName] || ""}
                          onChange={(e) => setParam(paramName, e.target.value)}
                          className="w-full"
                        />
                        <div className="text-xs text-gray-400 dark:text-gray-500">
                          Will default to: <span className="font-medium text-gray-500 dark:text-gray-400">"{getParameterFallback(paramName, '', currentTemplate?.parameter_mapping || currentTemplate?.custom_mapping || (Array.isArray(currentTemplate?.input_map) ? currentTemplate.input_map.reduce((acc, val, idx) => ({ ...acc, [getTemplateParameters()[idx]]: val }), {}) : {}))}"</span> if left empty
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>
            );
          })()}

          {Array.isArray(currentTemplate?.button_params) && currentTemplate?.button_params?.map((param, index) => {
            const label = param.label;
            const value = buttonValues[label] || '';
            const hint = param.hints || `Enter ${label.toLowerCase()}...`;
            return (
              <div key={index} className="space-y-1">
                <label className="block text-xs font-medium text-gray-600">
                  {label.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}
                </label>

                <input
                  type="text"
                  value={value}
                  onChange={(e) => handleButtonParameterChange(label, e.target.value)}
                  placeholder={`${hint} (leave empty for default)`}
                  className="w-full p-2 text-sm border border-gray-200 rounded-md focus:ring-1 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200"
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

          {/* Template Preview */}
          {currentTemplate && (
            <div className="space-y-2">
              <Label className="text-sm font-medium">{tr("Preview")}</Label>
              <div className="p-3 bg-muted/30 rounded-lg border">
                <div className="text-sm text-foreground whitespace-pre-wrap max-h-32 overflow-y-auto custom-scrollbar">
                  {getPreviewMessage()}
                </div>
              </div>
            </div>
          )}

        <DialogFooter className="flex-row gap-2">
          <Button variant="outline" onClick={handleClose} disabled={busy}>
            {tr("Cancel")}
          </Button>
          <Button
            onClick={handleCreate}
            disabled={!phone.trim() || !firstName.trim() || !selectedTemplate || busy || !canSend}
            className="bg-primary hover:bg-primary/90"
          >
            {busy ? "Sending..." : "Send Template"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
};
