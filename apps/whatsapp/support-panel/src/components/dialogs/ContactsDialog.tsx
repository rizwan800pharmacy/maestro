import React, { useState } from 'react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { MessageCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useChatRedux } from '@/hooks/useChatRedux';
import { NewChatModal } from './NewChatModal';

interface Contact {
  name: {
    first_name: string;
    formatted_name: string;
  };
  phones: Array<{
    phone: string;
    wa_id: string;
    type?: string;
  }>;
}

interface ContactsDialogProps {
  isOpen: boolean;
  onClose: () => void;
  contacts: Contact[];
  templates?: any[]; // Add templates prop for NewChatModal
}

interface PreSelectedContact {
  name: string;
  phone: string;
  wa_id?: string;
}

export const ContactsDialog = ({ isOpen, onClose, contacts, templates = [] }: ContactsDialogProps) => {
  const { conversations, setSelectedConversation } = useChatRedux();
  const [isNewChatModalOpen, setIsNewChatModalOpen] = useState(false);
  const [selectedContactForChat, setSelectedContactForChat] = useState<Contact | null>(null);

  // Pre-fill NewChatModal with contact data when opening
  const handleNewChatOpen = (contact: Contact) => {
    setSelectedContactForChat(contact);
    setIsNewChatModalOpen(true);
  };

  const getInitials = (name: string) => {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .toUpperCase()
      .slice(0, 2);
  };

  const formatPhoneNumber = (phone: string) => {
    // Basic phone number formatting
    const cleaned = phone.replace(/\D/g, '');
    if (cleaned.length === 12 && cleaned.startsWith('971')) {
      // UAE number format
      return `+971 ${cleaned.slice(3, 6)} ${cleaned.slice(6, 9)} ${cleaned.slice(9)}`;
    }
    return phone;
  };

  const handleMessageClick = (contact: Contact, phone: { phone: string; wa_id: string }) => {
    // Check if conversation already exists
    const existingConversation = conversations.find(conv =>
      conv.phone === phone.phone || conv.phone === phone.wa_id || conv.phone === `+971${phone.phone}`
    );

    if (existingConversation) {
      // Navigate to existing conversation
      setSelectedConversation(existingConversation.id);
      onClose();
    } else {
      // Open new chat modal with pre-filled contact data
      setSelectedContactForChat(contact);
      setIsNewChatModalOpen(true);
    }
  };

  const handleNewChatClose = () => {
    setIsNewChatModalOpen(false);
    setSelectedContactForChat(null);
  };

  // Transform selected contact to preSelectedContact format for NewChatModal
  const getPreSelectedContact = (): PreSelectedContact | undefined => {
    if (!selectedContactForChat) return undefined;

    const firstPhone = selectedContactForChat.phones?.[0];
    if (!firstPhone) return undefined;

    return {
      name: selectedContactForChat.name?.formatted_name || selectedContactForChat.name?.first_name || '',
      phone: firstPhone.phone,
      wa_id: firstPhone.wa_id,
    };
  };

  return (
    <>
      <Dialog open={isOpen} onOpenChange={onClose}>
        <DialogContent className="max-w-md">
          <DialogHeader>
            <DialogTitle>
              {contacts.length === 1 ? 'Contact Details' : `${contacts.length} Contacts`}
            </DialogTitle>
          </DialogHeader>

          <div className="space-y-4 max-h-96 overflow-y-auto">
            {Array.isArray(contacts) && contacts.map((contact, index) => (
              <div key={index} className="border border-border rounded-lg p-4">
                <div className="flex items-center gap-3 mb-3">
                  <Avatar className="w-12 h-12">
                    <AvatarFallback className="bg-primary/10 text-primary">
                      {getInitials(contact.name?.formatted_name || contact.name?.first_name || 'Unknown')}
                    </AvatarFallback>
                  </Avatar>
                  <div>
                    <h3 className="font-medium text-sm">
                      {contact.name?.formatted_name || contact.name?.first_name || 'Unknown Contact'}
                    </h3>
                    {contact.name?.first_name && contact.name?.first_name !== contact.name?.formatted_name && (
                      <p className="text-xs text-muted-foreground">
                        {contact.name.first_name}
                      </p>
                    )}
                  </div>
                </div>

                <div className="space-y-2">
                  {contact.phones?.map((phone, phoneIndex) => (
                    <div key={phoneIndex} className="flex items-center justify-between">
                      <div className="flex items-center gap-2">
                        <span className="text-sm">{formatPhoneNumber(phone.phone)}</span>
                        {phone.type && (
                          <span className="text-xs text-muted-foreground bg-muted px-2 py-1 rounded">
                            {phone.type}
                          </span>
                        )}
                      </div>
                      <Button
                        size="sm"
                        variant="outline"
                        className="h-8 px-2"
                        onClick={() => handleMessageClick(contact, phone)}
                      >
                        <MessageCircle className="w-3 h-3" />
                      </Button>
                    </div>
                  ))}
                </div>
              </div>
            ))}
          </div>
        </DialogContent>
      </Dialog>

      <NewChatModal
        open={isNewChatModalOpen}
        onClose={handleNewChatClose}
        templates={templates}
        preSelectedContact={getPreSelectedContact()}
      />
    </>
  );
};
