import React from 'react';
import { Badge } from '@/components/ui/badge';
import { useChatRedux } from '@/hooks/useChatRedux';

const tags = [
  { id: 'urgent', label: 'Urgent', color: 'bg-red-100 text-red-700' },
  { id: 'vip', label: 'VIP', color: 'bg-yellow-100 text-yellow-700' },
  { id: 'prescription', label: 'Prescription', color: 'bg-green-100 text-green-700' },
  { id: 'delivery', label: 'Delivery', color: 'bg-blue-100 text-blue-700' },
  { id: 'complaint', label: 'Complaint', color: 'bg-orange-100 text-orange-700' },
  { id: 'followup', label: 'Follow-up', color: 'bg-purple-100 text-purple-700' }
];

export const TagChips = () => {
  const { activeTags, setActiveTags } = useChatRedux();

  const toggleTag = (tagId: string) => {
    setActiveTags(
      activeTags.includes(tagId) 
        ? activeTags.filter(id => id !== tagId)
        : [...activeTags, tagId]
    );
  };

  return (
    <div className="flex flex-wrap gap-2">
      {tags.map((tag) => {
        const isActive = activeTags.includes(tag.id);
        
        return (
          <Badge
            key={tag.id}
            variant={isActive ? "default" : "outline"}
            className={`cursor-pointer transition-colors hover:opacity-80 ${
              isActive ? 'bg-primary text-primary-foreground' : tag.color
            }`}
            onClick={() => toggleTag(tag.id)}
          >
            {tag.label}
          </Badge>
        );
      })}
    </div>
  );
};
