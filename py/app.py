from flask import Flask, request, jsonify
import pandas as pd
import joblib

app = Flask(__name__)

model_species = joblib.load('model_species.pkl')
model_size = joblib.load('model_size.pkl')
label_encoders = joblib.load('label_encoders_v2.pkl')

@app.route('/predict', methods=['POST'])
def predict_pet():
    try:
        data = request.get_json()
        input_data = pd.DataFrame([data])
        
        for col in ['housingType', 'experienceLevel', 'petSizePreferences']:
            input_data[col] = label_encoders[col].transform(input_data[col])
            
        pred_species_num = model_species.predict(input_data)[0]
        pred_size_num = model_size.predict(input_data)[0]
        
        predicted_species = label_encoders['recSpecies'].inverse_transform([pred_species_num])[0]
        predicted_size = label_encoders['recSize'].inverse_transform([pred_size_num])[0]
        
        return jsonify({
            'success': True,
            'recommended_species': predicted_species,
            'recommended_size': predicted_size
        })
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)})


@app.route('/calculate_match', methods=['POST'])
def calculate_match():
    try:
        data = request.get_json()
        user_prefs = pd.DataFrame([data['preferences']])
        pet_species = data['pet_species']
        pet_size = data['pet_size']
        
        for col in ['housingType', 'experienceLevel', 'petSizePreferences']:
            user_prefs[col] = label_encoders[col].transform(user_prefs[col])
            
        pred_species = label_encoders['recSpecies'].inverse_transform([model_species.predict(user_prefs)[0]])[0]
        pred_size = label_encoders['recSize'].inverse_transform([model_size.predict(user_prefs)[0]])[0]
        
        match_score = 0
        if pred_species == pet_species:
            match_score += 60
            if pred_size == pet_size:
                match_score += 40
            elif pet_size == 'Medium':
                match_score += 20
        else:
            match_score += 15
            
        return jsonify({
            'success': True,
            'match_percentage': match_score
        })
    except Exception as e:
        return jsonify({'success': False, 'error': str(e)})

if __name__ == '__main__':
    app.run(debug=True, port=5000)