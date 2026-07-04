import os
import sys
import json
import warnings
warnings.filterwarnings("ignore")
import mysql.connector
import numpy as np
import google.generativeai as genai
from sklearn.metrics.pairwise import cosine_similarity
import argparse

# --- Configuration ---
def load_env():
    env_path = os.path.join(os.path.dirname(__file__), '.env')
    if os.path.exists(env_path):
        with open(env_path, 'r', encoding='utf-8') as f:
            for line in f:
                if '=' in line:
                    key, value = line.strip().split('=', 1)
                    os.environ[key] = value

load_env()
API_KEY = os.environ.get('GEMINI_API_KEY')

if not API_KEY or 'YOUR' in API_KEY:
    print(json.dumps({"error": "Missing Gemini API Key in .env file"}))
    sys.exit(0)

genai.configure(api_key=API_KEY)

# --- Database Setup ---
db_config = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "coop_db",
    "charset": "utf8"
}

def get_db_connection():
    return mysql.connector.connect(**db_config)

# --- Functions ---
def get_embeddings(texts):
    model = 'models/gemini-embedding-001'
    result = genai.embed_content(
        model=model,
        content=texts,
        task_type="retrieval_document"
    )
    if 'embedding' in result:
        return result['embedding']
    return result['embeddings']

def get_match_reasoning(student_profile, top_companies, cv_path=None, port_path=None):
    model = genai.GenerativeModel('models/gemini-1.5-flash', generation_config={"response_mime_type": "application/json"})
    
    # Handle files
    content_parts = []
    
    intro = f"""
    You are an AI Job Matching Expert. Analyze the student's profile and match them with the top 6 companies.
    
    Student Profile (Form Data):
    {student_profile}
    
    Top 6 Candidates from Embedding Search:
    {json.dumps(top_companies, ensure_ascii=False, indent=2)}
    
    Instructions:
    1. Read the provided CV and Portfolio files (if any) to get a deeper understanding of the student's actual skills, projects, and quality.
    2. Rank the 6 companies based on both form data and file content.
    3. Provide a 'match_score' (0-100) for suitability.
    4. Provide a 'chance_score' (0-100) for probability of being hired.
    5. Provide a brief explanation (reason) in Thai for why they match, specifically mentioning details found in their CV or Portfolio if relevant.
    
    Return the result strictly in this JSON format:
    {{
        "matches": [
            {{
                "company_id": ...,
                "company_name": "...",
                "match_score": 95,
                "chance_score": 85,
                "reason": "..."
            }},
            ...
        ]
    }}
    """
    content_parts.append(intro)
    
    if cv_path and os.path.exists(cv_path):
        try:
            cv_file = genai.upload_file(cv_path)
            content_parts.append("\nStudent CV Contents:")
            content_parts.append(cv_file)
        except: pass
        
    if port_path and os.path.exists(port_path):
        try:
            port_file = genai.upload_file(port_path)
            content_parts.append("\nStudent Portfolio Contents:")
            content_parts.append(port_file)
        except: pass
    
    response = model.generate_content(content_parts)
    return json.loads(response.text)

# --- Main Execution ---
if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("profile", help="Student profile text")
    parser.add_argument("--cv", help="Path to CV PDF", default=None)
    parser.add_argument("--port", help="Path to Portfolio PDF", default=None)
    
    args = parser.parse_args()
    student_profile = args.profile
    cv_path = args.cv
    port_path = args.port
    
    conn = get_db_connection()
    cursor = conn.cursor(dictionary=True)

    # 1. Fetch Companies
    cursor.execute("SELECT id, `ชื่อสถานประกอบการ` as name, position, skills_required, interest_required FROM companies")
    companies = cursor.fetchall()
    
    if not companies:
        print(json.dumps({"error": "No companies found"}))
        conn.close()
        sys.exit(0)

    # 2. Get Embeddings (Quick selection)
    texts = [f"{c['name']} {c.get('position', '')} {c.get('skills_required', '')}" for c in companies]
    job_vecs = get_embeddings(texts)
    student_vec = get_embeddings([student_profile])[0]

    # 3. Calculate Similarity
    scores = cosine_similarity([student_vec], job_vecs)[0]
    top_indices = np.argsort(scores)[-6:][::-1]
    
    top_candidates = []
    for idx in top_indices:
        c = companies[idx]
        top_candidates.append({
            "id": c['id'],
            "name": c['name'],
            "details": f"Position: {c.get('position', '')}, Skills: {c['skills_required']}, Interests: {c['interest_required']}"
        })

    # 4. Refine with LLM + Multimodal (CV/Port)
    try:
        final_result = get_match_reasoning(student_profile, top_candidates, cv_path, port_path)
        print(json.dumps(final_result, ensure_ascii=False))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
    
    conn.close()