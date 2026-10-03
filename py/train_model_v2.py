import pandas as pd
import random
import csv
from sklearn.model_selection import train_test_split
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import LabelEncoder
import joblib

headers = ['housingType', 'experienceLevel', 'petSizePreferences', 'hasChildren', 'hasOtherPet', 'recSpecies', 'recSize']
data = []

for _ in range(1000):
    housing = random.choice(['Apartment', 'Landed', 'Condo'])
    experience = random.choice(['Beginner', 'Medium', 'Expert'])
    size_pref = random.choice(['Small', 'Medium', 'Large'])
    kids = random.choice([True, False])
    other_pets = random.choice([True, False])
    
    if housing == 'Apartment':
        recSpecies = 'Cat' if size_pref == 'Small' else random.choice(['Cat', 'Dog'])
        recSize = 'Small'
    elif housing == 'Landed':
        recSpecies = 'Dog'
        recSize = size_pref
    elif experience == 'Beginner' and kids:
        recSpecies = 'Dog'
        recSize = 'Medium'
    else:
        recSpecies = random.choice(['Dog', 'Cat'])
        recSize = size_pref

    data.append([housing, experience, size_pref, kids, other_pets, recSpecies, recSize])

with open('smart_pet_data.csv', mode='w', newline='') as file:
    writer = csv.writer(file)
    writer.writerow(headers)
    writer.writerows(data)

df = pd.read_csv('smart_pet_data.csv')
label_encoders = {}
categorical_columns = ['housingType', 'experienceLevel', 'petSizePreferences', 'recSpecies', 'recSize']

for col in categorical_columns:
    le = LabelEncoder()
    df[col] = le.fit_transform(df[col])
    label_encoders[col] = le 

X = df[['housingType', 'experienceLevel', 'petSizePreferences', 'hasChildren', 'hasOtherPet']]

y_species = df['recSpecies']
y_size = df['recSize']

model_species = RandomForestClassifier(n_estimators=50, random_state=42)
model_size = RandomForestClassifier(n_estimators=50, random_state=42)

model_species.fit(X, y_species)
model_size.fit(X, y_size)

joblib.dump(model_species, 'model_species.pkl')
joblib.dump(model_size, 'model_size.pkl')
joblib.dump(label_encoders, 'label_encoders_v2.pkl')

print("Success! AI is now trained to predict Species and Size, completely ignoring Breeds.")