import dotenv from "dotenv";
dotenv.config();

import { GoogleGenAI } from "@google/genai";

const ai = new GoogleGenAI({
  apiKey: process.env.GEMINI_API_KEY,
});

async function main() {
  try {
    const prompt = process.argv.slice(2).join(" ");

    if (!process.env.GEMINI_API_KEY) {
      throw new Error("Missing GEMINI_API_KEY in .env");
    }

    if (!prompt) {
      console.log('Usage: node gemini.js "your prompt here"');
      return;
    }

    const response = await ai.models.generateContent({
      model: "gemini-3-flash-preview",
      contents: prompt,
    });

    console.log("\nGemini response:\n");
    console.log(response.text);
  } catch (error) {
    console.error("Gemini error:");
    console.error(error);
  }
}

main();