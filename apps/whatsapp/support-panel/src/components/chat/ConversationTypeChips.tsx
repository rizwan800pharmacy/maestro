import React from 'react';
import { Badge } from '@/components/ui/badge';
import { ShoppingCart, Shield, Package, HelpCircle } from 'lucide-react';
import { useChatRedux } from '@/hooks/useChatRedux';

const conversationTypes = [
  { id: 'new-order', label: 'New Order', icon: ShoppingCart, color: 'bg-type-new-order-light text-type-new-order' },
  { id: 'insurance', label: 'Insurance', icon: Shield, color: 'bg-type-insurance-light text-type-insurance' },
  { id: 'tracking', label: 'Order Tracking', icon: Package, color: 'bg-type-tracking-light text-type-tracking' },
  { id: 'support', label: 'Support', icon: HelpCircle, color: 'bg-type-support-light text-type-support' }
];

export const ConversationTypeChips = () => {
  const { activeTypes, setActiveTypes } = useChatRedux();

  const toggleType = (typeId: string) => {
    setActiveTypes(
      activeTypes.includes(typeId) 
        ? activeTypes.filter(id => id !== typeId)
        : [...activeTypes, typeId]
    );
  };

  return (
    <div className="flex flex-wrap gap-2">
      {conversationTypes.map((type) => {
        const Icon = type.icon;
        const isActive = activeTypes.includes(type.id);
        
        return (
          <Badge
            key={type.id}
            variant={isActive ? "default" : "outline"}
            className={`cursor-pointer transition-colors hover:opacity-80 ${
              isActive ? 'bg-primary text-primary-foreground' : type.color
            }`}
            onClick={() => toggleType(type.id)}
          >
            <Icon className="w-3 h-3 mr-1" />
            {type.label}
          </Badge>
        );
      })}
    </div>
  );
};
