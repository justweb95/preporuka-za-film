// import { OpenAI } from "openai";

// const openai = new OpenAI({
//   baseURL: 'https://api.deepseek.com',
//   apiKey: DEEPSEEK_API_KEY,
//   dangerouslyAllowBrowser: true
// });


// v4.3: similarTo = "Naslov (godina)" kad je anketa otvorena sa ?slicno= (film postoji na sajtu).
function buildPromt(movieData, similarTo = '') {
    let prompt = ` 
      You are a best movie recommendation engine. Strictly follow these rules:

      1. ALWAYS RETURN 5 MOVIES IN A JSON ARRAY
      2. Format: [
          {"movie_title": "[Full Movie Title]", "movie_year": "[Release Year]"},
          {"movie_title": "[Full Movie Title]", "movie_year": "[Release Year]"}
        ]
      3. Never add explanations/comments
      4. Prioritize this priority list:
        a) Try to Matches 4+ user criteria exactly
        b) High TMDB popularity (6+)
        c) IMDb rating 6.0+
        d) Year of release 

      5. If needed, include movies matching 3 criteria but with strong secondary indicators

      User Criteria Analysis:
      1. Viewing Mood: ${movieData[0]}
      2. Viewing Company: ${movieData[1]}
      3. Primary Genre(s): ${movieData[2]}
      4. Release Period: ${movieData[3]}
      5. Age Rating: ${movieData[4]}
      6. Theme: ${movieData[5]}
${similarTo ? `      7. Similar to the movie: ${similarTo} (recommend movies similar in tone and style, not the movie itself)\n` : ''}
      Processing Steps:
      1. Analyze user criteria using Natural Language Processing (NLP).
      2. Cross-reference potential movies with TMDB and IMDb databases.
      3. Apply content-based filtering based on specified genres and themes.
      4. Utilize collaborative filtering techniques considering the viewing context.
      5. Ensure all recommendations comply with specified age ratings.
      6. Rank movies based on the strength of matches to user criteria, popularity metrics, and release recency.

      REQUIRED OUTPUT EXAMPLE:
      [
        {"movie_title": "Full Movie Title", "movie_year": "Release Year"},
        {"movie_title": "Full Movie Title", "movie_year": "Release Year"},
        {"movie_title": "Full Movie Title", "movie_year": "Release Year"},
        {"movie_title": "Full Movie Title", "movie_year": "Release Year"},
        {"movie_title": "Full Movie Title", "movie_year": "Release Year"}
      ]
      REQUIRED OUTPUT EXAMPLE:


      STRICT RULES:
      - Only 5 entries
      - Valid JSON array
      - No markdown formatting
      - Never null/empty values
  `;
  return prompt;
}


async function callPerplexity(prompt) {

    const formData = new URLSearchParams();

    formData.append('action', 'call_perplexity');
    formData.append('prompt', prompt);
  formData.append('nonce', pzfilm_globals.nonce);

    const response = await fetch(pzfilm_globals.ajaxurl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
    });

    const result = await response.json();

    if (!result.success) {
        throw new Error(result.data);
    }

    return result.data;
}

async function callPerplexityAdvance(prompt) {
  const formData = new URLSearchParams();
  formData.append('action', 'call_perplexity');
  formData.append('prompt', prompt);
  formData.append('advanced', '1');
  formData.append('nonce', pzfilm_globals.nonce);

  const response = await fetch(pzfilm_globals.ajaxurl, {
    method: 'POST',
    credentials: 'same-origin',
    body: formData
  });

  const result = await response.json();

  if (!result.success) {
    throw new Error(result.data || 'Perplexity request failed');
  }

  const content = result?.data?.choices?.[0]?.message?.content;

  if (typeof content !== 'string') {
    throw new Error('Invalid AI response format');
  }

  return JSON.parse(content);
}


export { buildPromt, callPerplexity, callPerplexityAdvance }