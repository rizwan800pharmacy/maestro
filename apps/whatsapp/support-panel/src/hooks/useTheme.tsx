import { createContext, useContext, useEffect, useState, useCallback } from 'react';
import { useSelector, useDispatch } from 'react-redux';
import { RootState } from '../redux/store';
import { setTheme } from '../redux/actions/uiActions';

type Theme = 'light' | 'dark' | 'system';

interface ThemeContextType {
  theme: Theme;
  actualTheme: 'light' | 'dark'; // The computed theme (resolves system to light/dark)
  toggleTheme: () => void;
  setTheme: (theme: Theme) => void;
}

const ThemeContext = createContext<ThemeContextType | undefined>(undefined);

// Theme colors for meta tags (matches navbar primary color in dark mode)
const THEME_COLORS = {
  light: '#e0f2fe',
  dark: '#1f2c44',
};

// Helper to resolve system preference to actual theme
const resolveTheme = (theme: Theme): 'light' | 'dark' => {
  return 'light';
};

// Apply theme colors to meta tags
const applyMetaThemeColor = (theme: 'light' | 'dark') => {
  const themeColor = document.querySelector('meta[name="theme-color"]');
  const appleStatusBar = document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]');
  
  if (themeColor) {
    themeColor.setAttribute('content', THEME_COLORS[theme]);
  }
  
  if (appleStatusBar) {
    if (theme === 'dark') {
      appleStatusBar.setAttribute('content', 'black-translucent');
    } else {
      appleStatusBar.setAttribute('content', 'default');
    }
  }
};

export const ThemeProvider = ({ children }: { children: React.ReactNode }) => {
  const dispatch = useDispatch();
  const reduxTheme = useSelector((state: RootState) => state.ui.theme);
  
  const [actualTheme, setActualTheme] = useState<'light' | 'dark'>(() => {
    return 'light';
  });

  // Apply meta theme color on mount
  useEffect(() => {
    applyMetaThemeColor('light');
  }, []);

  // Apply theme to document
  const applyTheme = useCallback((newTheme: 'light' | 'dark') => {
    const root = window.document.documentElement;
    root.classList.remove('dark');
    applyMetaThemeColor('light');
  }, []);

  // Update theme when redux theme changes
  useEffect(() => {
    setActualTheme('light');
    applyTheme('light');
    if (reduxTheme !== 'light') {
      dispatch(setTheme('light'));
    }
    localStorage.setItem('theme', 'light');
  }, [reduxTheme, applyTheme, dispatch]);

  const handleToggleTheme = useCallback(() => {
    dispatch(setTheme('light'));
  }, [dispatch]);

  const handleSetTheme = useCallback((_newTheme: Theme) => {
    dispatch(setTheme('light'));
  }, [dispatch]);

  return (
    <ThemeContext.Provider value={{ 
      theme: 'light',
      actualTheme,
      toggleTheme: handleToggleTheme, 
      setTheme: handleSetTheme 
    }}>
      {children}
    </ThemeContext.Provider>
  );
};

export const useTheme = () => {
  const context = useContext(ThemeContext);
  if (context === undefined) {
    throw new Error('useTheme must be used within a ThemeProvider');
  }
  return context;
};
