import React, { useState } from 'react';
import { Badge } from '@/components/ui/badge';

const filterChips = [
  { id: 'all', label: 'All', active: true },
  { id: 'starred', label: 'Starred', active: false },
  { id: 'priority', label: 'Priority', active: false }
];

export const FilterChips = () => {
  const [activeChips, setActiveChips] = useState(['all']);

  const toggleChip = (chipId: string) => {
    if (chipId === 'all') {
      setActiveChips(['all']);
    } else {
      const newActive = activeChips.includes(chipId)
        ? activeChips.filter(id => id !== chipId)
        : [...activeChips.filter(id => id !== 'all'), chipId];
      setActiveChips(newActive.length === 0 ? ['all'] : newActive);
    }
  };

  return (
    <div className="flex flex-wrap gap-2">
      {filterChips.map((chip) => (
        <Badge
          key={chip.id}
          variant={activeChips.includes(chip.id) ? "default" : "outline"}
          className="cursor-pointer transition-colors hover:bg-primary/10"
          onClick={() => toggleChip(chip.id)}
        >
          {chip.label}
        </Badge>
      ))}
    </div>
  );
};
