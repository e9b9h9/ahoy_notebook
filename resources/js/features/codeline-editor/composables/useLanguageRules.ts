import { ref } from 'vue';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

export interface LanguageRule {
  id: number;
  language_id: number;
  extension?: string | null;
  opening_tag: string | null;
  closing_tag: string | null;
  created_at?: string;
  updated_at?: string;
  language_name?: string; // For display purposes
}

export interface DetectionResult {
  languageId: number;
  languageName?: string;
  matchedRule?: LanguageRule;
  matchType: 'extension' | 'tags' | 'unknown';
}

export function useLanguageRules() {
  const languageRules = ref<LanguageRule[]>([]);
  const isLoading = ref(false);
  const toast = useToast();
  
  // Default unknown language ID
  const UNKNOWN_LANGUAGE_ID = 1;
  
  // Load all language rules
  const loadLanguageRules = async () => {
    try {
      isLoading.value = true;
      const response = await axios.get('/api/language-rules');
      languageRules.value = response.data.rules || [];
      return languageRules.value;
    } catch (error: any) {
      console.error('Error loading language rules:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to load language rules',
        life: 3000
      });
      return [];
    } finally {
      isLoading.value = false;
    }
  };
  
  /**
   * Detect language for a file based on its extension and/or content
   * @param filename The filename with extension
   * @param content The file content to check for language-specific tags
   * @returns DetectionResult with language ID and detection method
   */
  const detectLanguage = (filename: string, content?: string): DetectionResult => {
    // Default to unknown language
    const defaultResult: DetectionResult = {
      languageId: UNKNOWN_LANGUAGE_ID,
      languageName: 'unknown',
      matchType: 'unknown'
    };
    
    if (!languageRules.value.length) {
      console.warn('Language rules not loaded, defaulting to unknown language');
      return defaultResult;
    }
    
    // Extract file extension if present
    const extension = filename.includes('.') 
      ? '.' + filename.split('.').pop()?.toLowerCase() 
      : null;
    
    // First try to match by extension
    if (extension) {
      const extensionRule = languageRules.value.find(rule => 
        rule.extension?.toLowerCase() === extension.toLowerCase()
      );
      
      if (extensionRule) {
        return {
          languageId: extensionRule.language_id,
          languageName: extensionRule.language_name,
          matchedRule: extensionRule,
          matchType: 'extension'
        };
      }
    }
    
    // If content is provided, try to match by opening/closing tags
    // regardless of whether there's an extension or not
    if (content) {
      // Get rules with defined opening and closing tags
      const tagRules = languageRules.value.filter(
        rule => rule.opening_tag && rule.closing_tag && 
               rule.opening_tag.trim() !== '' && rule.closing_tag.trim() !== ''
      );
      
      for (const rule of tagRules) {
        if (rule.opening_tag && rule.closing_tag &&
            content.includes(rule.opening_tag) && content.includes(rule.closing_tag)) {
          return {
            languageId: rule.language_id,
            languageName: rule.language_name,
            matchedRule: rule,
            matchType: 'tags'
          };
        }
      }
      
      // If there's an opening tag but no closing tag (e.g., for HTML-like languages)
      const openingTagRules = languageRules.value.filter(
        rule => rule.opening_tag && rule.opening_tag.trim() !== '' && 
               (!rule.closing_tag || rule.closing_tag.trim() === '')
      );
      
      for (const rule of openingTagRules) {
        if (rule.opening_tag && content.includes(rule.opening_tag)) {
          return {
            languageId: rule.language_id,
            languageName: rule.language_name,
            matchedRule: rule,
            matchType: 'tags'
          };
        }
      }
    }
    
    // Default to unknown language if no match found
    return defaultResult;
  };
  
  /**
   * Detect multiple language sections within a file
   * Useful for mixed-language files like Vue components
   * @param filename The filename with extension
   * @param content The file content
   * @returns Array of language sections with line ranges and language IDs
   */
  const detectLanguageSections = (filename: string, content: string) => {
    console.log(`[detectLanguageSections] Processing file: ${filename}`);
    
    // If no content provided, return empty array
    if (!content) {
      console.log(`[detectLanguageSections] No content provided for ${filename}`);
      return [];
    }
    
    const lines = content.split('\n');
    console.log(`[detectLanguageSections] File has ${lines.length} lines`);
    
    // Step 1: Get the base language from file extension
    const extension = filename.includes('.') 
      ? '.' + filename.split('.').pop()?.toLowerCase() 
      : null;
    
    console.log(`[detectLanguageSections] File extension: ${extension}`);
    
    // Define the type for the section
    interface LanguageSection {
      languageId: number;
      languageName?: string;
      startLine: number;
      endLine: number;
      matchType: 'tags' | 'extension';
      tag?: string;
    }
    
    // Step 2: Find language rules that match this file extension
    const extensionRules = languageRules.value.filter(rule => 
      rule.extension?.toLowerCase() === extension?.toLowerCase()
    );
    
    console.log(`[detectLanguageSections] Found ${extensionRules.length} rules for extension ${extension}`);
    
    // For debugging only - log all the rules we've found
    extensionRules.forEach((rule, index) => {
      console.log(`[detectLanguageSections] Rule ${index + 1}:`, {
        id: rule.id,
        language_id: rule.language_id,
        language_name: rule.language_name,
        extension: rule.extension,
        opening_tag: rule.opening_tag,
        closing_tag: rule.closing_tag
      });
    });
    
    // Step 3: Special handling for Vue files
    if (extension === '.vue') {
      console.log('[detectLanguageSections] Processing Vue file with exact tag matching');
      
      // Examine the content to find all sections
      const fileContent = content.substring(0, 200) + '...'; // Just show beginning for debugging
      console.log(`[detectLanguageSections] Beginning of file content: ${fileContent}`);
      
      const detectedSections: LanguageSection[] = [];
      
      // For each rule that has both extension=.vue and opening/closing tags
      for (const rule of extensionRules) {
        if (!rule.opening_tag || !rule.closing_tag) continue;
        
        const openTag = rule.opening_tag.trim();
        const closeTag = rule.closing_tag.trim();
        
        console.log(`[detectLanguageSections] Looking for sections with openTag="${openTag}", closeTag="${closeTag}"`);
        
        // Find all occurrences of this tag pair
        let lineIndex = 0;
        while (lineIndex < lines.length) {
          const line = lines[lineIndex];
          
          // Check for exact tag matches (use case-insensitive search for reliability)
          if (line.toLowerCase().includes(openTag.toLowerCase())) {
            console.log(`[detectLanguageSections] Found potential opening tag at line ${lineIndex}: ${line}`);
            
            const sectionStart = lineIndex;
            let sectionEnd = null;
            
            // Look for the closing tag
            for (let j = lineIndex + 1; j < lines.length; j++) {
              if (lines[j].toLowerCase().includes(closeTag.toLowerCase())) {
                sectionEnd = j;
                console.log(`[detectLanguageSections] Found matching closing tag at line ${j}: ${lines[j]}`);
                break;
              }
            }
            
            // If we found a complete section
            if (sectionEnd !== null) {
              console.log(`[detectLanguageSections] Found section: ${rule.language_name}, lines ${sectionStart}-${sectionEnd}`);
              
              detectedSections.push({
                languageId: rule.language_id,
                languageName: rule.language_name,
                startLine: sectionStart,
                endLine: sectionEnd,
                matchType: 'tags',
                tag: openTag
              });
              
              // Skip to the end of this section
              lineIndex = sectionEnd + 1;
              continue;
            } else {
              console.log(`[detectLanguageSections] Found opening tag but no matching closing tag for: ${openTag}`);
            }
          }
          
          lineIndex++;
        }
      }
      
      // If we found sections, return them
      if (detectedSections.length > 0) {
        console.log(`[detectLanguageSections] Returning ${detectedSections.length} detected sections for Vue file:`);
        console.log(JSON.stringify(detectedSections, null, 2));
        return detectedSections;
      }
      
      console.log('[detectLanguageSections] No sections found with the exact rules, falling back to default logic');
    }
    
    // Step 4: Find any sections based on tag rules
    const tagSections: LanguageSection[] = [];
    
    // Run through all tag rules, not just those for this extension
    for (const rule of languageRules.value) {
      if (!rule.opening_tag || !rule.closing_tag) continue;
      
      let lineIndex = 0;
      
      // Scan through lines looking for tag pairs
      while (lineIndex < lines.length) {
        const line = lines[lineIndex];
        
        // If we find an opening tag
        if (line.toLowerCase().includes(rule.opening_tag.toLowerCase())) {
          const sectionStart = lineIndex;
          
          // Look for the closing tag
          let sectionEnd = null;
          for (let j = lineIndex + 1; j < lines.length; j++) {
            if (lines[j].toLowerCase().includes(rule.closing_tag.toLowerCase())) {
              sectionEnd = j;
              break;
            }
          }
          
          // If we found a complete section
          if (sectionEnd !== null) {
            tagSections.push({
              languageId: rule.language_id,
              languageName: rule.language_name,
              startLine: sectionStart,
              endLine: sectionEnd,
              matchType: 'tags',
            });
            
            // Skip to the end of this section
            lineIndex = sectionEnd + 1;
            continue;
          }
        }
        
        lineIndex++;
      }
    }
    
    // If we found tag sections, return them
    if (tagSections.length > 0) {
      console.log(`[detectLanguageSections] Found ${tagSections.length} generic tag sections`);
      return tagSections;
    }
    
    // Step 5: If no section was found, return a default language for the entire file
    // Use the first rule with matching extension but no tags, if found
    const extensionOnlyRule = extensionRules.find(rule => 
      !rule.opening_tag || rule.opening_tag.trim() === '' || 
      !rule.closing_tag || rule.closing_tag.trim() === ''
    );
    
    if (extensionOnlyRule) {
      console.log(`[detectLanguageSections] Using extension-only rule for ${filename}: ${extensionOnlyRule.language_name}`);
      return [{
        languageId: extensionOnlyRule.language_id,
        languageName: extensionOnlyRule.language_name,
        startLine: 0,
        endLine: lines.length - 1,
        matchType: 'extension'
      }];
    }
    
    // Final fallback: unknown language
    console.log(`[detectLanguageSections] No language rules matched for ${filename}, using unknown language`);
    return [{
      languageId: UNKNOWN_LANGUAGE_ID,
      languageName: 'unknown',
      startLine: 0,
      endLine: lines.length - 1,
      matchType: 'extension'
    }];
  };
  
  // Create a new language rule
  const createLanguageRule = async (rule: Omit<LanguageRule, 'id' | 'created_at' | 'updated_at' | 'language_name'>) => {
    try {
      isLoading.value = true;
      const response = await axios.post('/api/language-rules', rule);
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language rule created successfully',
          life: 3000
        });
        
        // Reload rules after creating a new one
        await loadLanguageRules();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to create language rule');
      }
    } catch (error: any) {
      console.error('Error creating language rule:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to create language rule',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  // Update an existing language rule
  const updateLanguageRule = async (id: number, rule: Partial<Omit<LanguageRule, 'id' | 'created_at' | 'updated_at' | 'language_name'>>) => {
    try {
      isLoading.value = true;
      const response = await axios.put(`/api/language-rules/${id}`, rule);
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language rule updated successfully',
          life: 3000
        });
        
        // Reload rules after updating
        await loadLanguageRules();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to update language rule');
      }
    } catch (error: any) {
      console.error('Error updating language rule:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to update language rule',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  // Delete a language rule
  const deleteLanguageRule = async (id: number) => {
    try {
      isLoading.value = true;
      const response = await axios.delete(`/api/language-rules/${id}`);
      
      if (response.data.success) {
        toast.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Language rule deleted successfully',
          life: 3000
        });
        
        // Reload rules after deleting
        await loadLanguageRules();
        return true;
      } else {
        throw new Error(response.data.message || 'Failed to delete language rule');
      }
    } catch (error: any) {
      console.error('Error deleting language rule:', error);
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: error.response?.data?.message || 'Failed to delete language rule',
        life: 3000
      });
      return false;
    } finally {
      isLoading.value = false;
    }
  };
  
  // Get rules for a specific language
  const getRulesForLanguage = (languageId: number) => {
    return languageRules.value.filter(rule => rule.language_id === languageId);
  };
  
  return {
    languageRules,
    isLoading,
    loadLanguageRules,
    createLanguageRule,
    updateLanguageRule,
    deleteLanguageRule,
    getRulesForLanguage,
    detectLanguage,
    detectLanguageSections,
    UNKNOWN_LANGUAGE_ID
  };
} 