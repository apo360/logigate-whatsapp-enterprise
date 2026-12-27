import config from './playwright.config.js';
export default {...config, testIgnore:[], use:{...config.use, baseURL:'http://127.0.0.1:8012'}};
