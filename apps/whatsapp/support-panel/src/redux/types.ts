// Types for Redux State Management
export interface Message {
  id: number | string;
  type: 'sent' | 'received' | 'internal' | 'system' | 'assignment' | 'transfer' | 'resolve' | 'initiate' | 'contacts' | 'location';
  message_type?: 'initiate' | 'assignment' | 'resolve' | 'transfer' | 'contacts' | 'location' | 'onhold';
  direction?: 'in' | 'out';
  isTemplate: boolean;
  template_id?: number | null;
  created_at: string;
  content?: string;
  body?: string; // for assignment/internal notes
  timestamp?: string; // Formatted display timestamp
  rawTimestamp?: string; // ISO timestamp for sorting
  status?: 'sending' | 'sent' | 'delivered' | 'read' | 'failed';
  agent?: string;
  action?: 'assigned' | 'transferred' | 'resolved' | 'onhold';
  isPinned?: boolean;
  pinnedUntil?: Date;
  pinnedBy?: string;
  // New pin array format from backend
  pin?: {
    id: number;
    user_id: number;
    message_id: string;
    expires_at: string;
    created_at?: string;
    updated_at?: string;
    user?: {
      id: number;
      name: string;
    };
  }[];
  reactions?: { emoji: string; count: number; users: string[] }[];
  wamid?: string; // WhatsApp Message ID for replies
  replyToWamid?: string; // WhatsApp Message ID of the message being replied to
  attachments?: {
    name: string;
    size: number;
    type: string;
    url?: string;
    mediaId?: string;
    caption?: string;
    isTemporary?: boolean; // Flag for temporary blob URLs
    uploadFailed?: boolean; // Flag for failed uploads
  }[];
  // For assignment/internal messages
  metadata?: {
    department_id?: number;
    assigned_from_id?: string | number;
    assigned_to_id?: string | number;
    [key: string]: any;
  };
}

export interface Conversation {
   id: number;
   customerName: string;
   lastMessage: string;
   timestamp: string;
   unreadCount: number;
   contact_id?: number | string | null;
   type: string;
   department_id?: number | null;
   department_name?: string;
   tags: string[];
   channel: string;
   slaTimer: string;
   slaStatus: 'safe' | 'warning' | 'critical';
   avatar: string;
   phone?: string;
   isPinned?: boolean;
   pinnedUntil?: Date;
   pinnedBy?: string;
   status: string;
   assigned_to?: number;
   assigned_to_name?: string; // Added for assignment success
   resolution_code?: string;
   resolution_summary?: string;
   onhold_reason?: string;
   onhold_details?: string;
   resolved_at?: string;
   isManuallyUnread?: boolean;
   contact?: {
     id: string | number;
     source_id?: string | number | null;
   };
   // Internal state properties
   _shouldRemoveFromMine?: boolean; // Mark conversations for removal from mine tab
 }

// Redux State Interfaces
export interface ConversationState {
  conversations: Conversation[];
  selectedConversation: number | null;
  selectedConversationData: Conversation | null;
  loading: boolean;
  error: string | null;
  // Frontend caching with different TTL for resolved vs active conversations
  lastFetchTime: number | null;
  cache: {
    active: { data: Conversation[]; timestamp: number | null; ttl: number };
    resolved: { data: Conversation[]; timestamp: number | null; ttl: number };
  };
}

export interface MessageState {
  messages: Record<number, Message[]>; // conversationId -> messages[]
  loading: boolean;
  error: string | null;
  replyingTo: Message | null;
}

export interface FilterState {
  activeFilter: string;
  activeTypes: string[];
  activeTags: string[];
  searchQuery: string;
}

export interface UIState {
  showCustomerCard: boolean;
  messageSearchQuery: string;
  theme: 'light' | 'dark' | 'system';
}

// Agent Types
export interface Agent {
  id: string;
  name: string;
  email: string;
  status: 'online' | 'busy' | 'away' | 'offline';
  presence?: 'online' | 'busy' | 'away' | 'offline'; // For API compatibility
  avatar: string;
  conversations: number;
  workload: number;
  lastSeen?: Date;
  availableForAssignment: boolean;
  department_id?: number;
  // Backend-calculated conversation counts
  conversation_counts?: {
    all: number;
    mine: number;
    awaiting: number;
    onhold: number;
    resolved: number;
    no_dept: number;
    // Backend now includes actual conversation arrays!
    awaiting_conversations?: any[];
    no_dept_conversations?: any[];
  };
  conversation_counts_by_dept?: {
    [departmentSlug: string]: {
      all: number;
      mine: number;
      awaiting: number;
      onhold: number;
      resolved: number;
      no_dept: number;
      // Backend conversation arrays by department
      all_conversations?: any[];
      mine_conversations?: any[];
      awaiting_conversations?: any[];
      onhold_conversations?: any[];
    };
  };
}

export interface TypingUser {
  id: string;
  name: string;
  conversationId: number;
  timestamp: number;
}

export interface AgentState {
  agents: Agent[];
  typingUsers: TypingUser[];
  loading: boolean;
  error: string | null;
}

// Template Types
export interface Template {
  id: number;
  name: string;
  language?: string;
  placeholders?: number;
  body?: string;
  header?: string;
  footer?: string;
  buttons?: any[];
  components?: {
    type: string;
    text?: string;
    format?: string;
    parameters?: any[];
  }[];
  core_json?: {
    input_map?: any[];
    [key: string]: any;
  };
}

export interface TemplateState {
  templates: Template[];
  loading: boolean;
  error: string | null;
}

// Department Types
export interface Department {
  id: number;
  name: string;
  slug: string;
  description?: string;
  icon?: string;
  is_active: number;
  conversations_count: number;
  created_at: string;
  updated_at: string;
}

export interface DepartmentState {
  departments: Department[];
  loading: boolean;
  error: string | null;
}

// Tag Types
export interface Tag {
  id: number;
  name: string;
  sort_order: number;
  enabled: number;
  created_at: string;
  updated_at: string;
}

export interface TagState {
  tags: Tag[];
  loading: boolean;
  error: string | null;
}

// Quick Reply Types
export interface QuickReply {
  id: number;
  title: string;
  content: string;
  department_id?: number;
  created_at: string;
  updated_at: string;
}

export interface QuickReplyState {
  quickReplies: QuickReply[];
  loading: boolean;
  error: string | null;
}

// Customer Types
export interface CustomerProfile {
  id: string;
  customer_id?: number;
  name: string;
  firstname?: string;
  lastname?: string;
  phone: string;
  email?: string;
  address?: string;
  addresses?: any[]; // Parsed from JSON string
  orders?: any[]; // Parsed from JSON string
  registered_date?: string;
  city?: string;
  country?: string;
  dateOfBirth?: string;
  medicalConditions?: string[];
  insuranceProvider?: string;
  preferences?: {
    language: string;
    notifications: boolean;
    deliveryInstructions?: string;
  };
  tags?: string[];
  notes?: CustomerNote[];
  // Order summary fields from API
  order_completed_count?: number;
  order_completed_total?: number;
  order_count?: number;
  order_total?: number;
  createdAt: Date;
  updatedAt: Date;
}

export interface CustomerNote {
  id: string;
  content: string;
  createdBy: string;
  createdAt: Date;
  type: 'general' | 'medical' | 'delivery' | 'complaint' | 'compliment';
}

export interface InternalNote {
  id: string;
  body: string;
  conversation_id: number;
  created_at: string;
  updated_at: string;
  direction: string;
  type: string;
  metadata: {
    sender_id: number;
    sender_name: string;
  };
}

export interface CustomerOrder {
  id: string;
  orderNumber: string;
  date: Date;
  status: 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';
  total: number;
  items: Array<{
    name: string;
    quantity: number;
    price: number;
  }>;
  deliveryAddress: string;
}

export interface CustomerInteraction {
  id: string;
  type: 'chat' | 'call' | 'email' | 'complaint' | 'order';
  date: Date;
  summary: string;
  agent: string;
  outcome: string;
  rating?: number;
}

export interface CustomerMedia {
  id: string;
  type: 'image' | 'document' | 'video';
  filename: string;
  url: string;
  uploadedAt: Date;
  uploadedBy: string;
  conversationId?: number;
}

export interface SystemMessage {
  id: string;
  wamid: string | null;
  direction: 'in' | 'out';
  type: 'assignment' | 'initiate' | 'resolve' | 'transfer' | 'onhold' | 'unhold';
  body: string | null;
  created_at: string;
  delivered_at: string | null;
  read_at: string | null;
  sent_at: string | null;
  send_status: string;
  metadata?: {
    resolved_by_id?: number;
    resolved_by_name?: string;
    resolution_code?: string;
    agent_name?: string;
    onhold_reason?: string;
    onhold_details?: string;
    [key: string]: any;
  };
}

export interface CustomerState {
  currentCustomer: CustomerProfile | null;
  customerNotes: CustomerNote[];
  internalNotes: InternalNote[];
  customerOrders: CustomerOrder[];
  customerInteractions: CustomerInteraction[];
  customerMedia: CustomerMedia[];
  systemMessages: SystemMessage[];
  searchResults: CustomerProfile[];
  searchQuery: string;
  loading: boolean;
  notesLoading: boolean;
  internalNotesLoading: boolean;
  ordersLoading: boolean;
  interactionsLoading: boolean;
  mediaLoading: boolean;
  systemMessagesLoading: boolean;
  searchLoading: boolean;
  error: string | null;
  notesError: string | null;
  internalNotesError: string | null;
  ordersError: string | null;
  interactionsError: string | null;
  mediaError: string | null;
  systemMessagesError: string | null;
  searchError: string | null;
}

// Action Payload Types
export interface AddMessagePayload {
  conversationId: number;
  content: string;
  type: 'sent' | 'internal';
  attachments?: File[];
  replyTo?: number;
  replyToWamid?: string; // WhatsApp Message ID for replies
  agent?: string;
}

export interface AddSystemMessagePayload {
  conversationId: number;
  content: string;
  action: 'assigned' | 'transferred' | 'resolved' | 'onhold';
}

export interface PinMessagePayload {
  conversationId: number;
  messageId: number;
  duration: number;
}

export interface ReactionPayload {
  conversationId: number;
  messageId: number | string;
  emoji: string;
}

export interface AddConversationPayload {
  phone: string;
  template: string;
  isExisting: boolean;
  customerName?: string;
  firstName?: string;  
  lastName?: string;
  templateData?: {
    templateId: string;
    templateName: string;
    templateLanguage: string;
    templateParams: string[];
  };
}
