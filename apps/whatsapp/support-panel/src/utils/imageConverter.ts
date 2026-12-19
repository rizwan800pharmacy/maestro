/**
 * Convert SVG file to PNG format for WhatsApp compatibility
 * WhatsApp doesn't support SVG files, so we convert them to PNG
 */
export const convertSvgToPng = (file: File): Promise<File> => {
  return new Promise((resolve, reject) => {
    // Create a file reader to read the SVG
    const reader = new FileReader();
    
    reader.onload = (e) => {
      const svgData = e.target?.result as string;
      
      // Create an image element to load the SVG
      const img = new Image();
      
      img.onload = () => {
        // Create a canvas to render the SVG
        const canvas = document.createElement('canvas');
        canvas.width = img.width || 1024; // Default width if not specified
        canvas.height = img.height || 1024; // Default height if not specified
        
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          reject(new Error('Failed to get canvas context'));
          return;
        }
        
        // Fill with white background (optional, for transparency)
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        // Draw the SVG image onto the canvas
        ctx.drawImage(img, 0, 0);
        
        // Convert canvas to blob (PNG format)
        canvas.toBlob((blob) => {
          if (!blob) {
            reject(new Error('Failed to convert SVG to PNG'));
            return;
          }
          
          // Create a new File object from the blob
          const pngFileName = file.name.replace(/\.svg$/i, '.png');
          const pngFile = new File([blob], pngFileName, {
            type: 'image/png',
            lastModified: Date.now()
          });
          
          resolve(pngFile);
        }, 'image/png', 0.95); // PNG format with 95% quality
      };
      
      img.onerror = () => {
        reject(new Error('Failed to load SVG image'));
      };
      
      // Load the SVG data as data URL
      img.src = svgData;
    };
    
    reader.onerror = () => {
      reject(new Error('Failed to read SVG file'));
    };
    
    reader.readAsDataURL(file);
  });
};

/**
 * Convert WebP file to JPEG format for better compatibility
 * Converts WebP images to JPEG for consistent format
 */
export const convertWebpToJpeg = (file: File): Promise<File> => {
  return new Promise((resolve, reject) => {
    // Create a file reader to read the WebP
    const reader = new FileReader();
    
    reader.onload = (e) => {
      const webpData = e.target?.result as string;
      
      // Create an image element to load the WebP
      const img = new Image();
      
      img.onload = () => {
        // Create a canvas to render the image
        const canvas = document.createElement('canvas');
        canvas.width = img.width;
        canvas.height = img.height;
        
        const ctx = canvas.getContext('2d');
        if (!ctx) {
          reject(new Error('Failed to get canvas context'));
          return;
        }
        
        // Draw the image onto the canvas
        ctx.drawImage(img, 0, 0);
        
        // Convert canvas to blob (JPEG format)
        canvas.toBlob((blob) => {
          if (!blob) {
            reject(new Error('Failed to convert WebP to JPEG'));
            return;
          }
          
          // Create a new File object from the blob
          const jpegFileName = file.name.replace(/\.webp$/i, '.jpg');
          const jpegFile = new File([blob], jpegFileName, {
            type: 'image/jpeg',
            lastModified: Date.now()
          });
          
          resolve(jpegFile);
        }, 'image/jpeg', 0.92); // JPEG format with 92% quality
      };
      
      img.onerror = () => {
        reject(new Error('Failed to load WebP image'));
      };
      
      // Load the WebP data as data URL
      img.src = webpData;
    };
    
    reader.onerror = () => {
      reject(new Error('Failed to read WebP file'));
    };
    
    reader.readAsDataURL(file);
  });
};

/**
 * Check if a file is an SVG
 */
export const isSvgFile = (file: File): boolean => {
  return file.type === 'image/svg+xml' || file.name.toLowerCase().endsWith('.svg');
};

/**
 * Check if a file is a WebP
 */
export const isWebpFile = (file: File): boolean => {
  return file.type === 'image/webp' || file.name.toLowerCase().endsWith('.webp');
};

/**
 * Process file attachments, converting SVG and WebP files to compatible formats
 */
export const processFileAttachment = async (file: File): Promise<File> => {
  if (isSvgFile(file)) {
    try {
      return await convertSvgToPng(file);
    } catch (error) {
      console.error('Failed to convert SVG to PNG:', error);
      // If conversion fails, return original file (will be sent as document)
      return file;
    }
  }
  
  if (isWebpFile(file)) {
    try {
      return await convertWebpToJpeg(file);
    } catch (error) {
      console.error('Failed to convert WebP to JPEG:', error);
      // If conversion fails, return original file
      return file;
    }
  }
  
  return file;
};
