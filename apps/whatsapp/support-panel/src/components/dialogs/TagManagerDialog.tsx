import { tr } from '@/contexts/LanguageContext';
import React, { useState, useEffect } from 'react';
import { useDispatch, useSelector } from 'react-redux';
import { X, Tag, Plus, Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { fetchTags, attachTags } from '@/redux/actions/tagActions';
import { Tag as TagType } from '@/redux/types';

interface TagManagerDialogProps {
  open: boolean;
  onOpenChange?: (open: boolean) => void;
  onClose?: () => void;
  conversationId?: number;
  customerName?: string;
  currentTags: string[];
  departmentName?: string;
  onUpdateTags?: (tags: string[]) => void;
}

export const TagManagerDialog = ({
   open,
   onOpenChange,
   onClose,
   conversationId,
   currentTags,
   departmentName,
   onUpdateTags
}: TagManagerDialogProps) => {
  const dispatch = useDispatch();
  const { tags, loading, error } = useSelector((state: any) => state.tags);
  const [selectedTags, setSelectedTags] = useState<string[]>([]);
  const [customTag, setCustomTag] = useState('');
  const [saving, setSaving] = useState(false);
  const [saveError, setSaveError] = useState<string | null>(null);
  const [isUserEditing, setIsUserEditing] = useState(false);

  // Predefined colors for tags - matching backend colors with dark mode support
  const getTagColor = (tagName: string) => {
    const colors: Record<string, string> = {
      urgent: 'bg-red-200 dark:bg-red-900/50 text-red-700 dark:text-red-300 border-red-300 dark:border-red-800',
      vip: 'bg-yellow-100 dark:bg-yellow-900/50 text-yellow-700 dark:text-yellow-300 border-yellow-200 dark:border-yellow-800',
      prescription: 'bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300 border-green-200 dark:border-green-800',
      delivery: 'bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800',
      complaint: 'bg-orange-100 dark:bg-orange-900/50 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800',
      followup: 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
      follow: 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
      'follow-up': 'bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800',
      insurance: 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
      refill: 'bg-teal-200 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 border-teal-300 dark:border-teal-800',
      consultation: 'bg-pink-200 dark:bg-pink-900/50 text-pink-700 dark:text-pink-300 border-pink-300 dark:border-pink-800',
      support: 'bg-cyan-100 dark:bg-cyan-900/50 text-cyan-700 dark:text-cyan-300 border-cyan-200 dark:border-cyan-800',
      inquiry: 'bg-lime-100 dark:bg-lime-900/50 text-lime-700 dark:text-lime-300 border-lime-200 dark:border-lime-800',
      order: 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
      refund: 'bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300 border-violet-200 dark:border-violet-800',
      medical: 'bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800',
      pharmacy: 'bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800',
      billing: 'bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
      technical: 'bg-pink-100 dark:bg-pink-900/50 text-pink-700 dark:text-pink-300 border-pink-200 dark:border-pink-800',
    };
    return colors[tagName.toLowerCase()] || 'bg-gray-100 dark:bg-gray-800/50 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700';
  };

  useEffect(() => {
    if (open && tags.length === 0) {
      dispatch(fetchTags() as any);
    }
  }, [open, tags.length, dispatch]);

  useEffect(() => {
    if (open) {
      // Only sync with Redux when dialog opens and user is not actively editing
      if (!isUserEditing) {
        const tagsToUse = Array.isArray(currentTags) ? currentTags : [];
        setSelectedTags([...tagsToUse]);
      }
      setSaving(false);
    } else {
      // Reset state when dialog closes
      setSelectedTags([]);
      setSaving(false);
      setIsUserEditing(false);
    }
  }, [open, currentTags, conversationId, isUserEditing]);


  const handleTagToggle = (tagName: string) => {
    // Mark user as actively editing to prevent polling interference
    if (!isUserEditing) {
      setIsUserEditing(true);
    }

    setSelectedTags(prev => {
      const isCurrentlySelected = prev.includes(tagName);
      return isCurrentlySelected
        ? prev.filter(t => t !== tagName)
        : [...prev, tagName];
    });
  };




  const handleAddCustomTag = () => {
    if (customTag.trim() && !selectedTags.includes(customTag.trim())) {
      // Mark user as actively editing to prevent polling interference
      if (!isUserEditing) {
        setIsUserEditing(true);
      }

      setSelectedTags(prev => [...prev, customTag.trim()]);
      setCustomTag('');
    }
  };

  const handleSave = async () => {
    if (saving) return; // Prevent multiple saves

    setSaving(true);

    try {
      // Send selected tags directly to API (department name is already filtered out)
      await dispatch(attachTags(conversationId, selectedTags) as any);

      // Update parent component's tags state before closing
      if (onUpdateTags) {
        onUpdateTags(selectedTags);
      }

      // Close dialog on success
      if (onOpenChange) {
        onOpenChange(false);
      } else if (onClose) {
        onClose();
      }
    } catch (error) {
      console.error('Failed to save tags:', error);
      setSaving(false);
    }
  };

  const handleClose = () => {
    if (onOpenChange) {
      onOpenChange(false);
    } else if (onClose) {
      onClose();
    }
  };

  const availableTags = React.useMemo(() => {
    return tags.filter((tag: TagType) => !selectedTags.includes(tag.name));
  }, [tags, selectedTags]);

  return (
    <Dialog open={open} onOpenChange={(isOpen) => {
      if (!isOpen) handleClose();
    }}>
      <DialogContent className="sm:max-w-lg border border-fuchsia-100 p-0 overflow-hidden">
        <DialogHeader className="px-5 py-4 border-b bg-gradient-to-r from-fuchsia-50 via-white to-indigo-50">
          <DialogTitle className="flex items-center gap-2 text-slate-800">
            <Tag className="w-5 h-5" />
            Add / Manage Tags
          </DialogTitle>
        </DialogHeader>

        <div className="space-y-4 p-5">
          {/* Current Tags */}
          {selectedTags.length > 0 && (
            <div>
              <h4 className="text-sm font-medium mb-2 text-slate-700">Current Tags</h4>
              <div className="flex flex-wrap gap-2">
                {selectedTags.map((tag) => (
                  <Badge
                    key={tag}
                    variant="secondary"
                    className={`${getTagColor(tag)} cursor-pointer hover:bg-destructive hover:text-destructive-foreground border pr-1`}
                    onClick={() => handleTagToggle(tag)}
                  >
                    {tag}
                    <X className="w-3 h-3 ml-1" />
                  </Badge>
                ))}
              </div>
            </div>
          )}

          {/* Add Custom Tag */}
          <div>
            <h4 className="text-sm font-medium mb-2 text-slate-700">Add Custom Tag</h4>
            <div className="flex gap-2">
              <Input
                placeholder="Enter tag name..."
                value={customTag}
                onChange={(e) => setCustomTag(e.target.value)}
                onKeyPress={(e) => e.key === 'Enter' && handleAddCustomTag()}
                className="flex-1"
              />
              <Button
                size="sm"
                onClick={handleAddCustomTag}
                disabled={!customTag.trim()}
              >
                <Plus className="w-4 h-4" />
              </Button>
            </div>
          </div>

          {/* Available Tags */}
          <div>
            <h4 className="text-sm font-medium mb-2 text-slate-700">Available Tags</h4>
            {loading ? (
              <div className="text-sm text-muted-foreground">Loading tags...</div>
            ) : (
              <div className="flex flex-wrap gap-2 max-h-40 overflow-y-auto rounded-lg border border-slate-200 p-3 bg-slate-50/60">
                {availableTags.map((tag: TagType) => (
                  <Badge
                    key={tag.id}
                    variant="outline"
                    className={`cursor-pointer hover:bg-accent ${getTagColor(tag.name)} border`}
                    onClick={() => handleTagToggle(tag.name)}
                  >
                    {tag.name}
                  </Badge>
                ))}
                {availableTags.length === 0 && !loading && (
                  <div className="text-sm text-muted-foreground">{tr("No tags available")}</div>
                )}
              </div>
            )}
          </div>
        </div>

        <div className="flex justify-end gap-2 px-5 py-4 border-t bg-slate-50">
          <Button variant="outline" onClick={handleClose}>
            {tr("Cancel")}
          </Button>
          <Button onClick={handleSave} disabled={saving}>
            <Check className="w-4 h-4 mr-2" />
            {saving ? 'Saving...' : 'Save Tags'}
          </Button>
        </div>
      </DialogContent>
    </Dialog>
  );
};
