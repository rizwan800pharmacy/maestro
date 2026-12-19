/**
 * Time formatting utilities matching frontend-logic implementation
 */

/**
 * Format timestamp for conversation list
 * Shows time if today, "Yesterday" if yesterday, or date if older
 */
export function formatListTime(iso: string | Date | null | undefined): string {
  if (!iso) return "";
  
  const d = new Date(iso);
  const now = new Date();
  
  // If today, show time in HH:MM format
  if (d.toDateString() === now.toDateString()) {
    return d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
  }
  
  // If yesterday, show "Yesterday"
  const yesterday = new Date(now);
  yesterday.setDate(now.getDate() - 1);
  if (d.toDateString() === yesterday.toDateString()) {
    return "Yesterday";
  }
  
  // If older, show date in "Mon 5" format
  return d.toLocaleDateString([], { month: "short", day: "numeric" });
}

/**
 * Format timestamp for message bubbles
 * Always shows time in HH:MM format
 */
export function formatMessageTime(iso: string | Date | null | undefined): string {
  if (!iso) return "";
  
  const d = new Date(iso);
  return d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
}

/**
 * Get preview text for conversation list
 */
export function getPreviewText(conversation: any): string {
  return (
    conversation.last_body ??
    conversation.last_message ??
    conversation.lastMessage ??
    conversation.last?.body ??
    (conversation.last?.type ? `[${conversation.last.type}]` : "")
  )?.slice(0, 80) || "";
}

/**
 * Format relative time (e.g., "3m", "2h", "1d")
 */
export function formatRelativeTime(iso: string | Date | null | undefined): string {
  if (!iso) return "";
  
  const d = new Date(iso);
  const now = new Date();
  const diffMs = now.getTime() - d.getTime();
  const diffMinutes = Math.floor(diffMs / (1000 * 60));
  const diffHours = Math.floor(diffMinutes / 60);
  const diffDays = Math.floor(diffHours / 24);
  
  if (diffMinutes < 60) {
    return diffMinutes <= 1 ? "now" : `${diffMinutes}m`;
  } else if (diffHours < 24) {
    return `${diffHours}h`;
  } else {
    return `${diffDays}d`;
  }
}
