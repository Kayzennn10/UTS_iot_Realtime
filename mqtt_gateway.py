import paho.mqtt.client as mqtt
import mysql.connector
import json
import time

# --- Konfigurasi Database Laragon ---
DB_HOST = "localhost"
DB_USER = "root" # Sesuaikan
DB_PASS = "oop"     # Sesuaikan
DB_NAME = "sensor_db" # Sesuaikan

# --- Konfigurasi MQTT ---
MQTT_BROKER = "broker.hivemq.com"
MQTT_PORT = 1883 
TOPIC_SENSOR = "projekIoT/sensor" # Topik dari Wokwi

def on_connect(client, userdata, flags, rc, properties):  # <--- TAMBAHKAN 'properties' DI SINI
    if rc == 0:
        print("Connected to MQTT Broker!")
        client.subscribe(TOPIC_SENSOR)
        print(f"Subscribed to topic: {TOPIC_SENSOR}")
    else:
        print(f"Failed to connect, return code {rc}")

def on_message(client, userdata, msg):
    # 1. Parsing JSON Payload
    try:
        data = json.loads(msg.payload.decode())
    except json.JSONDecodeError:
        print("Invalid JSON received")
        return

    # Pastikan kunci data sesuai payload Wokwi (suhu, kelembapan, lux)
    suhu = data.get("suhu")
    kelembapan = data.get("kelembapan") 
    lux = data.get("lux")
    
    if suhu is None or kelembapan is None:
        return

    # 2. Menyimpan ke Database
    try:
        mydb = mysql.connector.connect(host=DB_HOST, user=DB_USER, password=DB_PASS, database=DB_NAME)
        mycursor = mydb.cursor()
        
        # Query INSERT
        sql = "INSERT INTO data_sensor (suhu, humidity, lux) VALUES (%s, %s, %s)"
        val = (float(suhu), float(kelembapan), int(lux))
        
        mycursor.execute(sql, val)
        mydb.commit()
        print(f"-> Successfully inserted data: Suhu={suhu}, Kelembapan={kelembapan}, Lux={lux}")

        mycursor.close()
        mydb.close()

    except mysql.connector.Error as err:
        print(f"Database error: {err}")

# --- Loop Utama ---
client = mqtt.Client(mqtt.CallbackAPIVersion.VERSION2)
client.on_connect = on_connect
client.on_message = on_message

client.connect(MQTT_BROKER, MQTT_PORT, 60)

# Loop ini harus berjalan terus-menerus di background
client.loop_forever()