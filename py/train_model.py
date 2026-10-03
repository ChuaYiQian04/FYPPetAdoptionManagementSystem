#this version is abandoned
#this version is abandoned
#this version is abandoned

import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import LabelEncoder
import joblib

print("Loading data...")
df = pd.read_csv('pet_adoption_data.csv')

label_encoders = {}
categorical_columns = ['housingType', 'experienceLevel', 'petSizePreferences', 'recommendedBreed']

for col in categorical_columns:
    le = LabelEncoder()
    df[col] = le.fit_transform(df[col])
    label_encoders[col] = le 

X = df[['housingType', 'experienceLevel', 'petSizePreferences', 'hasChildren', 'hasOtherPet']]

y = df['recommendedBreed']

X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)

print("Training the AI model...")
model = RandomForestClassifier(n_estimators=100, random_state=42)
model.fit(X_train, y_train)

accuracy = model.score(X_test, y_test)
print(f"Model trained successfully! Accuracy: {accuracy * 100:.2f}%")

print("Saving model and encoders for the Flask API...")
joblib.dump(model, 'pet_match_model.pkl')
joblib.dump(label_encoders, 'label_encoders.pkl')

print("Done! Your AI is ready.")