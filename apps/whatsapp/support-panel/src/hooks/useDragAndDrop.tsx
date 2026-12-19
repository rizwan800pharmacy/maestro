import { useState, useCallback, useRef } from 'react';

interface DragAndDropOptions {
  onFilesDropped: (files: File[]) => void;
  accept?: string[];
  maxFiles?: number;
  maxSize?: number; // in bytes
}

export const useDragAndDrop = (options: DragAndDropOptions) => {
  const { onFilesDropped, accept, maxFiles = 10, maxSize = 1 * 1024 * 1024 } = options; // 1MB default
  const [isDragging, setIsDragging] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const dragCounter = useRef(0);

  const validateFile = useCallback((file: File): boolean => {
    // Check file size
    if (file.size > maxSize) {
      setError(`File "${file.name}" is too large. Maximum size is ${Math.round(maxSize / 1024 / 1024)}MB.`);
      return false;
    }

    // Check file type
    if (accept && accept.length > 0) {
      const fileExtension = file.name.split('.').pop()?.toLowerCase();
      const isValidType = accept.some(acceptedType => {
        if (acceptedType.startsWith('.')) {
          return acceptedType.slice(1) === fileExtension;
        }
        return file.type.startsWith(acceptedType.replace('/*', ''));
      });

      if (!isValidType) {
        setError(`File type "${file.type}" is not supported.`);
        return false;
      }
    }

    return true;
  }, [accept, maxSize]);

  const handleDragEnter = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    dragCounter.current++;
    
    if (e.dataTransfer?.items && e.dataTransfer.items.length > 0) {
      setIsDragging(true);
      setError(null);
    }
  }, []);

  const handleDragLeave = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    dragCounter.current--;
    
    if (dragCounter.current === 0) {
      setIsDragging(false);
    }
  }, []);

  const handleDragOver = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    
    if (e.dataTransfer) {
      e.dataTransfer.dropEffect = 'copy';
    }
  }, []);

  const handleDrop = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragging(false);
    dragCounter.current = 0;

    if (e.dataTransfer?.files && e.dataTransfer.files.length > 0) {
      const files = Array.from(e.dataTransfer.files);
      
      if (files.length > maxFiles) {
        setError(`Too many files. Maximum allowed is ${maxFiles}.`);
        return;
      }

      const validFiles = files.filter(validateFile);
      
      if (validFiles.length > 0) {
        onFilesDropped(validFiles);
        setError(null);
      }
    }
  }, [onFilesDropped, maxFiles, validateFile]);

  const bindDropzone = useCallback(() => {
    return {
      onDragEnter: handleDragEnter,
      onDragLeave: handleDragLeave,
      onDragOver: handleDragOver,
      onDrop: handleDrop,
    };
  }, [handleDragEnter, handleDragLeave, handleDragOver, handleDrop]);

  return {
    isDragging,
    error,
    bindDropzone: bindDropzone(),
    clearError: () => setError(null),
  };
};