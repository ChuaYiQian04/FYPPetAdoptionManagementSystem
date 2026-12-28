# Pet Adoption Management System

A web application that helps adopters find pets across multiple animal shelters in Malaysia. Adopters can explore available pets, get personalized suggestions, submit supporting documents, and book a shelter visit. Shelter teams use the same system to review applications, manage appointments, and collect feedback after adoption.

[User guide](User%20Guide.pdf) · [Project report](documents/RSD_ChuaYiQian_Fulltext.docx.pdf) · [Project poster](documents/RSD_ChuaYiQian_Poster.pptx)

## How adoption works

1. **Find a pet.** An adopter browses pet profiles or saves household preferences to get suggestions.
2. **Apply.** The adopter uploads supporting documents. The system assigns the application to an active staff member at that shelter with the fewest pending requests and scheduled visits combined.
3. **Review.** Staff review the documents and pet match score. Approval reserves the pet and lets the adopter book a visit.
4. **Meet the pet.** The adopter selects an available appointment slot. Staff record the outcome after the visit.
5. **Share feedback.** After a successful adoption, the adopter can leave feedback from their adoption history.

## User roles

| Role | Main tasks |
| --- | --- |
| Adopter | Browse pets, manage preferences, track applications, book visits, and leave feedback |
| Shelter staff | Maintain pet profiles and photos, review applications, and manage the appointment calendar |
| Shelter admin | Manage staff accounts, monitor shelter activity, review feedback, and export reports |
| Super admin | Manage shelters and shelter administrators, review feedback, and view reports across shelters |

The interface includes English, Bahasa Melayu, and Chinese translations.

## How pet recommendations work

The PHP application sends five preferences to a local Flask service. These cover housing type, pet care experience, preferred pet size, children in the household, and other pets.

- **For adopters**, two random forest classifiers predict a species and size. The dashboard shows available pets of that species from active shelters, with matching sizes first.
- **For staff**, the service compares those predictions with the pet in an application. An exact species and size match scores 100%, for example. The score follows fixed rules and does not estimate the probability of a successful adoption.

The [training script](py/train_model_v2.py) generates synthetic examples. The repository includes the trained models and encoders, so you can run the [Flask service](py/app.py) without retraining them.

## Technology

| Component | Tools |
| --- | --- |
| Web application | PHP 8.2, MySQLi, MariaDB, Bootstrap 5, JavaScript |
| Recommendations | Python, Flask, scikit-learn, pandas, joblib |
| Charts, PDF reports, and email | Chart.js, Dompdf, PHPMailer |

## Getting started

See the [User Guide (PDF)](User%20Guide.pdf) for installation and setup instructions, plus illustrated walkthroughs for all four user roles.

## Project information

Developed by **Chua Yi Qian** as a final year project for the Bachelor of Information Technology (Honours) in Software Systems Development at Tunku Abdul Rahman University of Management and Technology, Kuala Lumpur, during the 2025/26 academic year.
