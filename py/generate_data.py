import csv
import random

headers = [
    'housingType', 'experienceLevel', 'petSizePreferences', 'hasChildren', 'hasOtherPet', 
    'recommendedSpecies', 'recommendedBreed', 'recommendedAge'
]

data = []

for _ in range(1000):
    housing = random.choice(['Apartment', 'Landed', 'Condo'])
    experience = random.choice(['Beginner', 'Medium', 'Expert'])
    size_pref = random.choice(['Small', 'Medium', 'Large'])
    kids = random.choice([True, False])
    other_pets = random.choice([True, False])
    
    if housing == 'Apartment' and size_pref == 'Small':
        species = 'Cat'
        breed = 'British Shorthair' if experience == 'Beginner' else 'Persian'
        age = random.randint(2, 5)
        
    elif housing == 'Landed' and size_pref == 'Large':
        species = 'Dog'
        breed = 'Golden Retriever' if kids else 'German Shepherd'
        age = random.randint(1, 4)
        
    elif experience == 'Beginner' and kids:
        species = 'Dog'
        breed = 'Beagle'
        age = random.randint(3, 6)
        
    elif housing == 'Condo' and size_pref in ['Medium', 'Large']:
        species = 'Cat'
        breed = 'Maine Coon'
        age = random.randint(1, 3)
        
    else:
        species = 'Dog'
        breed = 'Pug' if not kids else 'Toy Poodle'
        age = random.randint(2, 7)

    data.append([housing, experience, size_pref, kids, other_pets, species, breed, age])

with open('pet_adoption_data.csv', mode='w', newline='') as file:
    writer = csv.writer(file)
    writer.writerow(headers)
    writer.writerows(data)

print("Success! Dataset created with matching SQL vocabulary.")