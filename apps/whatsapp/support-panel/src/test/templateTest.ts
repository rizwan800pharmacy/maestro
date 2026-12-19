// Quick test for template fallbacks
import { replaceTemplateParameters, getParameterFallback } from '../utils/templateFallbacks';

// Test the function directly
const testTemplate = "Dear {{NAME}},\n\nThis message is regarding your address from 800 Pharmacy.";
const testValues = []; // Empty values to test fallbacks

console.log('🧪 Testing template fallbacks:');
console.log('Input template:', testTemplate);
console.log('Input values:', testValues);

const result = replaceTemplateParameters(testTemplate, testValues);
console.log('Result:', result);

// Test individual fallback
const nameCheck = getParameterFallback('NAME', '');
console.log('NAME fallback:', nameCheck);
