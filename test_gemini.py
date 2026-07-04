import os
import google.generativeai as genai

load_env = lambda: [os.environ.setdefault(k, v) for k, v in [line.strip().split('=', 1) for line in open('.env') if '=' in line]]
load_env()
genai.configure(api_key=os.environ.get('GEMINI_API_KEY'))

try:
    for m in genai.list_models():
        if 'generateContent' in m.supported_generation_methods:
            print(m.name)
except Exception as e:
    print("Error listing models:", e)
